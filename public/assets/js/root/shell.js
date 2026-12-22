(() => {
    'use strict';
    const launcher = document.getElementById('spatial-launcher');
    if (!launcher) return;

    const notice = document.querySelector('[data-network-notice]');
    function networkStatus() {
        const offline = !navigator.onLine;
        notice.textContent = offline
            ? 'Browser sedang offline. Periksa koneksi sebelum mengirim data.'
            : 'Tidak ada peringatan jaringan dari browser.';
        notice.closest('.dropdown').classList.toggle('is-offline', offline);
    }
    window.addEventListener('online', networkStatus);
    window.addEventListener('offline', networkStatus);
    networkStatus();

    // The original menu moves into a KTDrawer below the desktop breakpoint.
    const nav = document.getElementById('kt_header_nav');
    const menuStrip = nav.querySelector('.header-menu');
    const [left, right] = nav.querySelectorAll('.shell-pan');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    function updateButtons() {
        left.disabled = menuStrip.scrollLeft < 1;
        right.disabled = menuStrip.scrollWidth - menuStrip.clientWidth - menuStrip.scrollLeft < 2;
    }
    function fitMenu() {
        const compact = window.innerWidth < 992 || menuStrip.parentElement !== nav;
        const overflow = !compact && menuStrip.scrollWidth > nav.clientWidth + 1;
        left.hidden = right.hidden = !overflow;
        updateButtons();
    }
    [left, right].forEach((button, i) => button.addEventListener('click', () => {
        menuStrip.scrollBy({left: (i ? 1 : -1) * menuStrip.clientWidth * .8, behavior: motion.matches ? 'instant' : 'smooth'});
    }));
    menuStrip.addEventListener('scroll', updateButtons, {passive: true});
    window.addEventListener('resize', fitMenu);
    window.addEventListener('load', fitMenu);
    document.fonts?.ready.then(fitMenu);
    if ('ResizeObserver' in window) new ResizeObserver(fitMenu).observe(nav);
    fitMenu();

    // Retain KTMenu's click handlers for the disclosure links generated on the server.
    document.querySelectorAll('#kt_aside_menu, #kt_header_menu').forEach(menu => {
        menu.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            const parent = event.target.closest('.menu-item.show');
            const trigger = parent?.querySelector(':scope > span.menu-link');
            if (!trigger) return;
            event.preventDefault();
            if (menu.id === 'kt_header_menu' && window.innerWidth >= 992) {
                window.KTMenu?.getInstance(menu)?.hide(parent);
            } else trigger.click();
            trigger.focus();
        });
        menu.querySelectorAll('a.menu-link.active').forEach(link => link.setAttribute('aria-current', 'page'));
        menu.querySelectorAll('span.menu-link').forEach(link => {
            link.tabIndex = 0;
            link.setAttribute('role', 'button');
            const parent = link.parentElement;
            const sync = () => link.setAttribute('aria-expanded', parent.classList.contains('show'));
            sync();
            new MutationObserver(sync).observe(parent, {attributes: true, attributeFilter: ['class']});
            link.addEventListener('keydown', event => {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                const kt = window.KTMenu?.getInstance(menu);
                if (kt && menu.id === 'kt_header_menu' && window.innerWidth >= 992) {
                    if (parent.classList.contains('show')) kt.hide(parent);
                    else kt.show(parent);
                } else link.click();
            });
        });
    });

    const field = launcher.querySelector('input');
    const tiles = Array.from(launcher.querySelectorAll('.launcher-tile'));
    const status = launcher.querySelector('[role="status"]');
    const empty = launcher.querySelector('[data-launcher-empty]');
    const body = launcher.querySelector('.modal-body');
    const fine = matchMedia('(hover: hover) and (pointer: fine)');
    const labels = tiles.map(tile => Array.from(tile.querySelectorAll('strong, small'), el => el.textContent).join(' ').trim().toLocaleLowerCase('id'));
    function filterTiles() {
        const term = field.value.trim().toLocaleLowerCase('id');
        let count = 0;
        tiles.forEach((tile, index) => {
            tile.hidden = !labels[index].includes(term);
            if (!tile.hidden) tile.style.setProperty('--order', Math.min(count++, 10));
        });
        status.textContent = count + ' modul';
        empty.hidden = count !== 0;
        body.scrollTop = 0;
    }
    field.addEventListener('input', filterTiles);
    launcher.addEventListener('show.bs.modal', () => {
        field.value = '';
        filterTiles();
        document.body.classList.add('launcher-open');
    });
    launcher.addEventListener('shown.bs.modal', () => field.focus());
    launcher.addEventListener('hide.bs.modal', () => document.body.classList.remove('launcher-open'));
    const idleWarning = document.getElementById('session-idle-modal');
    idleWarning?.addEventListener('show.bs.modal', () => {
        bootstrap.Modal.getInstance(launcher)?.hide();
    });
    // Bootstrap removes modal-open at the end of the launcher's exit transition.
    launcher.addEventListener('hidden.bs.modal', () => {
        if (idleWarning?.classList.contains('show')) document.body.classList.add('modal-open');
    });
    launcher.addEventListener('keydown', event => {
        if (!['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const visible = tiles.filter(tile => !tile.hidden);
        if (!visible.length) return;
        if (event.target === field) {
            if (event.key !== 'ArrowDown') return;
            event.preventDefault();
            visible[0].focus();
            return;
        }
        const index = visible.indexOf(event.target);
        if (index < 0) return;
        const columns = getComputedStyle(visible[0].parentElement).gridTemplateColumns.split(' ').length;
        const step = {ArrowDown: columns, ArrowUp: -columns, ArrowLeft: -1, ArrowRight: 1}[event.key];
        event.preventDefault();
        if (index + step < 0) field.focus();
        else visible[Math.min(visible.length - 1, index + step)].focus();
    });
    tiles.forEach(tile => {
        tile.addEventListener('pointermove', event => {
            if (!fine.matches || motion.matches) return;
            const rect = tile.getBoundingClientRect();
            tile.style.setProperty('--tilt-x', (0.5 - (event.clientY - rect.top) / rect.height) * 6 + 'deg');
            tile.style.setProperty('--tilt-y', ((event.clientX - rect.left) / rect.width - 0.5) * 6 + 'deg');
        });
        tile.addEventListener('pointerleave', () => {
            tile.style.removeProperty('--tilt-x');
            tile.style.removeProperty('--tilt-y');
        });
    });
})();
