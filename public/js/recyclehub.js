(() => {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('menuToggle');
    const backdrop = document.querySelector('.sidebar-backdrop');

    if (!sidebar || !toggle) {
        return;
    }

    const mobileNavigation = window.matchMedia('(max-width: 992px)');

    const syncDesktopToggleState = () => {
        const isCollapsed = document.body.classList.contains('sidebar-collapsed');
        const label = isCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi';

        toggle.setAttribute('aria-expanded', String(!isCollapsed));
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
    };

    const closeNavigation = () => {
        sidebar.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Buka navigasi');
        toggle.title = 'Buka navigasi';

        if (backdrop) {
            backdrop.classList.remove('is-visible');
            backdrop.setAttribute('aria-hidden', 'true');
            backdrop.inert = true;
        }

        sidebar.inert = mobileNavigation.matches;
    };

    const openNavigation = () => {
        sidebar.inert = false;
        sidebar.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Tutup navigasi');
        toggle.title = 'Tutup navigasi';

        if (backdrop) {
            backdrop.inert = false;
            backdrop.setAttribute('aria-hidden', 'false');
            backdrop.classList.add('is-visible');
        }
    };

    const syncNavigationMode = () => {
        if (!mobileNavigation.matches) {
            closeNavigation();
            sidebar.inert = false;
            syncDesktopToggleState();
        } else {
            closeNavigation();
        }
    };

    toggle.addEventListener('click', () => {
        if (!mobileNavigation.matches) {
            document.body.classList.toggle('sidebar-collapsed');
            syncDesktopToggleState();
            return;
        }

        if (sidebar.classList.contains('open')) {
            closeNavigation();
        } else {
            openNavigation();
        }
    });

    backdrop?.addEventListener('click', closeNavigation);
    sidebar.querySelectorAll('nav a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileNavigation.matches) {
                closeNavigation();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            closeNavigation();
            toggle.focus();
        }
    });

    if (mobileNavigation.addEventListener) {
        mobileNavigation.addEventListener('change', syncNavigationMode);
    } else {
        mobileNavigation.addListener(syncNavigationMode);
    }

    syncNavigationMode();
})();
