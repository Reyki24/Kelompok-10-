(() => {
    let profilePreviewUrl = null;

    const releaseProfilePreview = () => {
        if (profilePreviewUrl) {
            URL.revokeObjectURL(profilePreviewUrl);
            profilePreviewUrl = null;
        }
    };

    const initializeProfilePhoto = () => {
        const photoInput = document.querySelector('[data-profile-photo-input]');
        const photoPreviews = document.querySelectorAll('[data-profile-photo-preview]');
        const photoFallbacks = document.querySelectorAll('[data-profile-photo-fallback]');
        const photoFilename = document.querySelector('[data-profile-photo-filename]');

        if (!photoInput || photoPreviews.length === 0 || photoInput.dataset.previewReady === 'true') {
            return;
        }

        photoInput.dataset.previewReady = 'true';

        const restoreProfilePhoto = () => {
            releaseProfilePreview();
            photoPreviews.forEach((image) => {
                const originalUrl = image.dataset.originalSrc || '';

                if (originalUrl) {
                    image.src = originalUrl;
                }

                image.hidden = !originalUrl;
            });
            photoFallbacks.forEach((fallback) => {
                fallback.hidden = Boolean(photoPreviews[0]?.dataset.originalSrc);
            });
        };

        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];

            if (!file) {
                restoreProfilePhoto();
                if (photoFilename) {
                    photoFilename.textContent = 'Belum ada foto baru yang dipilih.';
                }
                return;
            }

            if (photoFilename) {
                photoFilename.textContent = file.name;
            }

            if (!file.type.startsWith('image/')) {
                restoreProfilePhoto();
                if (photoFilename) {
                    photoFilename.textContent = file.name;
                }
                return;
            }

            releaseProfilePreview();
            profilePreviewUrl = URL.createObjectURL(file);
            photoPreviews.forEach((image) => {
                image.src = profilePreviewUrl;
                image.hidden = false;
            });
            photoFallbacks.forEach((fallback) => {
                fallback.hidden = true;
            });
        });
    };

    initializeProfilePhoto();
    window.addEventListener('pagehide', releaseProfilePreview);
    document.addEventListener('recyclehub:before-content-load', releaseProfilePreview);
    document.addEventListener('recyclehub:content-loaded', initializeProfilePhoto);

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

    const region = document.querySelector('[data-async-region]');
    const scriptLoads = new Map();
    let activeRequest = null;
    let requestVersion = 0;

    const setRegionState = (targetRegion, state) => {
        const skeleton = targetRegion.querySelector('[data-async-skeleton]');
        const content = targetRegion.querySelector('[data-async-content]');
        const error = targetRegion.querySelector('[data-async-error]');

        const isLoading = state === 'delay' || state === 'loading';
        const hasLoadedContent = targetRegion.dataset.loaded === 'true';
        targetRegion.setAttribute('aria-busy', String(isLoading));
        skeleton.hidden = state !== 'loading';
        content.hidden = state !== 'success'
            && !(state === 'delay' && hasLoadedContent)
            && !(state === 'error' && hasLoadedContent);
        error.hidden = state !== 'error';

        if (state === 'success' || state === 'error') {
            targetRegion.style.minHeight = '';
        }
    };

    const loadPageScripts = async (parsedDocument) => {
        const scripts = parsedDocument.querySelectorAll('#async-page-scripts script');

        for (const sourceScript of scripts) {
            if (sourceScript.src) {
                if (scriptLoads.has(sourceScript.src)) {
                    await scriptLoads.get(sourceScript.src);
                    continue;
                }

                const script = document.createElement('script');
                script.src = sourceScript.src;
                script.async = false;
                const load = new Promise((resolve, reject) => {
                    script.addEventListener('load', resolve, { once: true });
                    script.addEventListener('error', () => {
                        scriptLoads.delete(sourceScript.src);
                        script.remove();
                        reject(new Error(`Unable to load page script: ${sourceScript.src}`));
                    }, { once: true });
                });
                scriptLoads.set(sourceScript.src, load);
                document.body.append(script);
                await load;
                continue;
            }

            const script = document.createElement('script');
            script.textContent = sourceScript.textContent;
            document.body.append(script);
            script.remove();
        }
    };

    const updatePageChrome = (parsedDocument) => {
        document.title = parsedDocument.title;

        const currentHeading = document.querySelector('.topbar-heading h1');
        const nextHeading = parsedDocument.querySelector('.topbar-heading h1');
        if (currentHeading && nextHeading) {
            currentHeading.textContent = nextHeading.textContent;
        }

        const nextCurrentLink = parsedDocument.querySelector('.sidebar nav a[aria-current="page"]');
        document.querySelectorAll('.sidebar nav a').forEach((link) => {
            const nextLink = Array.from(parsedDocument.querySelectorAll('.sidebar nav a'))
                .find((candidate) => candidate.getAttribute('href') === link.getAttribute('href'));
            const isCurrent = nextLink === nextCurrentLink;
            link.classList.toggle('active', isCurrent);

            if (isCurrent) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const skeletonVariantForUrl = (url) => {
        const path = new URL(url, window.location.href).pathname;

        if (path === '/admin/dashboard') {
            return 'dashboard';
        }

        if (path === '/admin/laporan') {
            return 'report';
        }

        if (path === '/nasabah/dashboard') {
            return 'customer-dashboard';
        }

        if (path === '/admin/setoran') {
            return 'transactions';
        }

        if (path === '/nasabah/setoran') {
            return 'history';
        }

        if (path === '/nasabah/penarikan') {
            return 'withdrawal';
        }

        if (path === '/nasabah/harga') {
            return 'cards';
        }

        if (path === '/nasabah/pengajuan-setoran/create'
            || /\/nasabah\/pengajuan-setoran\/[^/]+\/edit$/.test(path)) {
            return 'form';
        }

        if (path === '/nasabah/profil') {
            return 'profile';
        }

        if (/^\/admin\/verifikasi-setoran\/[^/]+$/.test(path)
            || /^\/nasabah\/pengajuan-setoran\/[^/]+$/.test(path)) {
            return 'detail';
        }

        return 'table';
    };

    const applySkeletonForUrl = (targetRegion, url) => {
        const variant = skeletonVariantForUrl(url);
        const template = document.querySelector(`[data-skeleton-template="${variant}"]`);
        const skeleton = targetRegion.querySelector('[data-async-skeleton]');

        if (template && skeleton) {
            skeleton.innerHTML = template.innerHTML;
        }
    };

    const loadRegion = async (targetRegion, url, { pushHistory = false } = {}) => {
        activeRequest?.abort();
        const requestController = new AbortController();
        const currentRequestVersion = ++requestVersion;
        activeRequest = requestController;
        let skeletonTimer;
        const clearLoadingTimers = () => {
            window.clearTimeout(skeletonTimer);
        };

        targetRegion.dispatchEvent(new CustomEvent('recyclehub:before-content-load', { bubbles: true }));
        applySkeletonForUrl(targetRegion, url);
        const skeleton = targetRegion.querySelector('[data-async-skeleton]');
        const currentHeight = targetRegion.getBoundingClientRect().height;
        const wasSkeletonHidden = skeleton.hidden;
        skeleton.hidden = false;
        const skeletonHeight = skeleton.getBoundingClientRect().height;
        skeleton.hidden = wasSkeletonHidden;
        targetRegion.style.minHeight = `${Math.ceil(Math.max(currentHeight, skeletonHeight))}px`;
        setRegionState(targetRegion, 'delay');
        skeletonTimer = window.setTimeout(() => {
            if (currentRequestVersion !== requestVersion) {
                return;
            }

            setRegionState(targetRegion, 'loading');
        }, 80);

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Async-Component': 'true',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                signal: requestController.signal,
            });

            if (currentRequestVersion !== requestVersion) {
                return;
            }

            if (response.redirected && new URL(response.url).pathname === '/login') {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                throw new Error(`Request failed with status ${response.status}`);
            }

            const pageMarkup = await response.text();
            const parsedDocument = new DOMParser().parseFromString(pageMarkup, 'text/html');
            const nextRegionContent = parsedDocument.querySelector('main.content');

            if (!nextRegionContent || parsedDocument.querySelector('[data-async-region]')) {
                throw new Error('The response did not contain the requested page content.');
            }

            if (currentRequestVersion !== requestVersion) {
                return;
            }

            document.querySelectorAll('.modal.show').forEach((modal) => {
                window.bootstrap?.Modal.getInstance(modal)?.hide();
            });

            const content = targetRegion.querySelector('[data-async-content]');
            content.innerHTML = nextRegionContent.innerHTML;
            targetRegion.dataset.asyncUrl = response.url;
            updatePageChrome(parsedDocument);

            if (pushHistory) {
                window.history.pushState({ asyncRegion: true }, '', response.url);
            } else {
                window.history.replaceState({ asyncRegion: true }, '', response.url);
            }

            await loadPageScripts(parsedDocument);
            if (currentRequestVersion !== requestVersion) {
                return;
            }

            targetRegion.dataset.loaded = 'true';
            setRegionState(targetRegion, 'success');
            document.dispatchEvent(new CustomEvent('recyclehub:content-loaded', {
                detail: { region: targetRegion },
            }));
        } catch (error) {
            if (error.name === 'AbortError' || currentRequestVersion !== requestVersion) {
                return;
            }

            console.error('Unable to load page content.', error);
            setRegionState(targetRegion, 'error');
        } finally {
            clearLoadingTimers();
            if (currentRequestVersion === requestVersion) {
                activeRequest = null;
            }
        }
    };

    if (region) {
        region.querySelector('[data-async-retry]')?.addEventListener('click', () => {
            loadRegion(region, region.dataset.asyncUrl);
        });

        document.addEventListener('click', (event) => {
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

            if (!link
                || event.button !== 0
                || event.metaKey
                || event.ctrlKey
                || event.shiftKey
                || event.altKey
                || link.target
                || link.hasAttribute('download')) {
                return;
            }

            const insideRegion = link.closest('[data-async-content]');
            const insideSidebar = link.closest('.sidebar nav');

            if (!insideRegion && !insideSidebar) {
                return;
            }

            const target = new URL(link.href, window.location.href);
            if (target.href === window.location.href) {
                return;
            }

            if (target.origin !== window.location.origin || target.hash && target.pathname === window.location.pathname) {
                return;
            }

            event.preventDefault();
            window.scrollTo(0, 0);
            loadRegion(region, target.href, { pushHistory: true });
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)
                || !form.closest('[data-async-content]')
                || form.method.toLowerCase() !== 'get') {
                return;
            }

            event.preventDefault();
            const target = new URL(form.action || region.dataset.asyncUrl, window.location.href);
            target.search = new URLSearchParams(new FormData(form)).toString();
            loadRegion(region, target.href, { pushHistory: true });
        });

        window.addEventListener('popstate', () => {
            loadRegion(region, window.location.href);
        });

        loadRegion(region, region.dataset.asyncUrl);
    }
})();
