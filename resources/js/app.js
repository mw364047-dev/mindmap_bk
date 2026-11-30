import '../css/brand-logo.css';
import './bootstrap';
import './ui';
import './student-practice';

import './mindmap/canvas';
import './mindmap/feedback';

import './guru-observasi';


// Show/hide the password on the login form without changing its value.
document.addEventListener('click', (event) => {
    const eventTarget = event.target;
    const targetElement = eventTarget instanceof Element ? eventTarget : eventTarget?.parentElement;
    const toggle = targetElement?.closest('[data-password-toggle]');
    if (!toggle) return;

    const inputId = toggle.getAttribute('data-password-toggle');
    const passwordInput = inputId ? document.getElementById(inputId) : null;
    if (!(passwordInput instanceof HTMLInputElement)) return;

    const isRevealing = passwordInput.type === 'password';
    passwordInput.type = isRevealing ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(isRevealing));
    toggle.setAttribute(
        'aria-label',
        isRevealing ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
    );

    const showIcon = toggle.querySelector('[data-password-show]');
    const hideIcon = toggle.querySelector('[data-password-hide]');
    if (showIcon) showIcon.hidden = isRevealing;
    if (hideIcon) hideIcon.hidden = !isRevealing;
});


// Accessible compact navigation for the teacher sidebar on small screens.
document.addEventListener('click', (event) => {
    const eventTarget = event.target;
    const targetElement = eventTarget instanceof Element ? eventTarget : eventTarget?.parentElement;
    const toggle = targetElement?.closest('[data-role-nav-toggle]');
    if (!toggle) return;

    const sidebar = toggle.closest('.role-sidebar--guru');
    if (!sidebar) return;

    const isOpen = sidebar.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    const sidebar = document.querySelector('.role-sidebar--guru.is-open');
    if (!sidebar) return;

    sidebar.classList.remove('is-open');
    sidebar.querySelector('[data-role-nav-toggle]')?.setAttribute('aria-expanded', 'false');
});
