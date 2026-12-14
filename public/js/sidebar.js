(function () {
    const STORAGE_KEY = 'papeterie_sidebar_collapsed';
    const MOBILE_BREAKPOINT = 900;
    const root = document.documentElement;
    const body = document.body;
    const sidebar = document.getElementById('app-sidebar');

    if (!sidebar) {
        return;
    }

    const desktopToggle = sidebar.querySelector('[data-sidebar-toggle]');
    const mobileOpenBtn = document.querySelector('[data-mobile-sidebar-open]');
    const mobileCloseBtn = sidebar.querySelector('[data-mobile-sidebar-close]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const submenuItems = Array.from(sidebar.querySelectorAll('[data-submenu]'));

    function isMobileViewport() {
        return window.innerWidth <= MOBILE_BREAKPOINT;
    }

    function isCollapsed() {
        return !isMobileViewport() && root.classList.contains('sidebar-collapsed');
    }

    function syncDesktopToggleState() {
        if (!desktopToggle) {
            return;
        }
        const collapsed = root.classList.contains('sidebar-collapsed');
        const label = collapsed ? 'Déployer le menu' : 'Réduire le menu';
        desktopToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        desktopToggle.setAttribute('aria-label', label);
        desktopToggle.setAttribute('title', label);
    }

    function closeAllFlyouts(exceptItem) {
        submenuItems.forEach((item) => {
            if (item !== exceptItem) {
                item.classList.remove('is-flyout-open');
                if (isCollapsed()) {
                    const btn = item.querySelector('[data-submenu-toggle]');
                    if (btn) {
                        btn.setAttribute('aria-expanded', 'false');
                    }
                }
            }
        });
    }

    function syncSubmenuAriaForViewport() {
        const collapsed = isCollapsed();
        submenuItems.forEach((item) => {
            const btn = item.querySelector('[data-submenu-toggle]');
            if (!btn) {
                return;
            }
            if (collapsed) {
                btn.setAttribute('aria-expanded', item.classList.contains('is-flyout-open') ? 'true' : 'false');
            } else {
                item.classList.remove('is-flyout-open');
                btn.setAttribute('aria-expanded', item.classList.contains('is-open') ? 'true' : 'false');
            }
        });
    }

    function openMobileDrawer() {
        body.classList.add('sidebar-mobile-open');
        if (backdrop) {
            backdrop.hidden = false;
        }
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', 'true');
        }
    }

    function closeMobileDrawer() {
        body.classList.remove('sidebar-mobile-open');
        if (backdrop) {
            backdrop.hidden = true;
        }
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', 'false');
        }
    }

    try {
        if (window.localStorage.getItem(STORAGE_KEY) === '1') {
            root.classList.add('sidebar-collapsed');
        }
    } catch (e) {
        // Ignore storage errors (e.g. private browsing restrictions).
    }

    syncDesktopToggleState();
    syncSubmenuAriaForViewport();

    if (desktopToggle) {
        desktopToggle.addEventListener('click', () => {
            const nextCollapsed = !root.classList.contains('sidebar-collapsed');
            root.classList.toggle('sidebar-collapsed', nextCollapsed);
            try {
                window.localStorage.setItem(STORAGE_KEY, nextCollapsed ? '1' : '0');
            } catch (e) {
                // Ignore storage errors.
            }
            syncDesktopToggleState();
            syncSubmenuAriaForViewport();
        });
    }

    submenuItems.forEach((item) => {
        const toggleBtn = item.querySelector('[data-submenu-toggle]');
        if (!toggleBtn) {
            return;
        }

        toggleBtn.addEventListener('click', () => {
            if (isCollapsed()) {
                const willOpen = !item.classList.contains('is-flyout-open');
                closeAllFlyouts(item);
                item.classList.toggle('is-flyout-open', willOpen);
                toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                return;
            }

            const willOpen = !item.classList.contains('is-open');
            item.classList.toggle('is-open', willOpen);
            toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });

    if (mobileOpenBtn) {
        mobileOpenBtn.addEventListener('click', openMobileDrawer);
    }

    if (mobileCloseBtn) {
        mobileCloseBtn.addEventListener('click', closeMobileDrawer);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileDrawer);
    }

    document.addEventListener('click', (event) => {
        if (!isCollapsed()) {
            return;
        }
        if (!(event.target instanceof Node) || !sidebar.contains(event.target)) {
            closeAllFlyouts(null);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        if (body.classList.contains('sidebar-mobile-open')) {
            closeMobileDrawer();
            if (mobileOpenBtn instanceof HTMLElement) {
                mobileOpenBtn.focus();
            }
        }
        if (isCollapsed()) {
            closeAllFlyouts(null);
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobileViewport() && body.classList.contains('sidebar-mobile-open')) {
            closeMobileDrawer();
        }
        syncSubmenuAriaForViewport();
    });
})();
