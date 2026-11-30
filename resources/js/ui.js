/**
 * Interaksi komponen UI Mind Map BK.
 * Menggunakan elemen <dialog> bawaan browser; tanpa paket JavaScript tambahan.
 */
document.addEventListener('click', (event) => {
    const openButton = event.target.closest('[data-dialog-open]');

    if (openButton) {
        const dialogId = openButton.getAttribute('data-dialog-open');
        const dialog = document.getElementById(dialogId);

        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.showModal();
        }

        return;
    }

    const closeButton = event.target.closest('[data-dialog-close]');

    if (closeButton) {
        const dialog = closeButton.closest('dialog');

        if (dialog instanceof HTMLDialogElement && dialog.open) {
            dialog.close();
        }
    }
});

// Klik pada area backdrop menutup dialog, tetapi klik isi dialog tidak.
document.addEventListener('click', (event) => {
    const dialog = event.target;

    if (dialog instanceof HTMLDialogElement && dialog.classList.contains('ui-dialog') && dialog.open) {
        const bounds = dialog.getBoundingClientRect();
        const inside = event.clientX >= bounds.left
            && event.clientX <= bounds.right
            && event.clientY >= bounds.top
            && event.clientY <= bounds.bottom;

        if (!inside) {
            dialog.close();
        }
    }
});


// Navigasi admin pada layar kecil. Desktop tetap memakai sidebar di kolom kiri.
(() => {
    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.querySelector('[data-admin-menu-toggle]');
    const backdrop = document.querySelector('[data-admin-sidebar-backdrop]');

    if (!sidebar || !toggle || !backdrop) return;

    const mobileQuery = window.matchMedia('(max-width: 767.98px)');

    const setMenuOpen = (open, restoreFocus = false) => {
        sidebar.classList.toggle('is-mobile-open', open);
        document.body.classList.toggle('admin-mobile-menu-open', open && mobileQuery.matches);
        toggle.setAttribute('aria-expanded', String(open));
        backdrop.hidden = !open;

        if (open) {
            sidebar.querySelector('a[href]')?.focus({ preventScroll: true });
        } else if (restoreFocus) {
            toggle.focus({ preventScroll: true });
        }
    };

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : event.target?.parentElement;
        if (!target) return;

        if (target.closest('[data-admin-menu-toggle]')) {
            setMenuOpen(!sidebar.classList.contains('is-mobile-open'));
            return;
        }

        if (target.closest('[data-admin-sidebar-backdrop]')) {
            setMenuOpen(false, true);
            return;
        }

        if (mobileQuery.matches && sidebar.contains(target) && target.closest('a[href]')) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!sidebar.classList.contains('is-mobile-open')) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            setMenuOpen(false, true);
            return;
        }

        if (event.key === 'Tab') {
            const focusable = Array.from(sidebar.querySelectorAll(
                'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )).filter((element) => element.getClientRects().length > 0);
            if (focusable.length === 0) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    mobileQuery.addEventListener?.('change', (event) => {
        if (!event.matches) setMenuOpen(false);
    });
})();


// Navigasi siswa: tombol Menu hanya dipakai pada viewport di bawah 768px.
(() => {
    const header = document.querySelector('.student-topbar');
    const toggle = header?.querySelector('[data-student-menu-toggle]');
    const actions = header?.querySelector('#student-navigation');
    if (!header || !toggle || !actions) return;

    const mobileQuery = window.matchMedia('(max-width: 767.98px)');

    const setMenuOpen = (open, restoreFocus = false) => {
        header.classList.toggle('is-menu-open', open && mobileQuery.matches);
        toggle.setAttribute('aria-expanded', String(open && mobileQuery.matches));
        toggle.setAttribute('aria-label', open && mobileQuery.matches ? 'Tutup menu navigasi' : 'Buka menu navigasi');

        const openIcon = toggle.querySelector('[data-student-menu-open]');
        const closeIcon = toggle.querySelector('[data-student-menu-close]');
        if (openIcon) openIcon.hidden = open && mobileQuery.matches;
        if (closeIcon) closeIcon.hidden = !(open && mobileQuery.matches);

        if (restoreFocus) toggle.focus({ preventScroll: true });
    };

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : event.target?.parentElement;
        if (!target) return;

        if (target.closest('[data-student-menu-toggle]')) {
            setMenuOpen(!header.classList.contains('is-menu-open'));
            return;
        }

        if (mobileQuery.matches && actions.contains(target) && target.closest('a[href]')) {
            setMenuOpen(false);
            return;
        }

        if (mobileQuery.matches && header.classList.contains('is-menu-open') && !header.contains(target)) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && header.classList.contains('is-menu-open')) {
            event.preventDefault();
            setMenuOpen(false, true);
        }
    });

    mobileQuery.addEventListener?.('change', (event) => {
        if (!event.matches) setMenuOpen(false);
    });
})();
