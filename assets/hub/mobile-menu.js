(() => {
    'use strict';
    const menu = document.getElementById('hub-mobile-menu');
    const trigger = document.querySelector('[data-hub-menu-open]');
    if (!menu || !trigger) return;
    const mobile = window.matchMedia('(max-width:670px)');
    trigger.addEventListener('click', () => {
        if (!mobile.matches || menu.open) return;
        menu.showModal();
        trigger.setAttribute('aria-expanded', 'true');
        document.documentElement.classList.add('hub-mobile-menu-open');
    });
    menu.querySelector('[data-hub-menu-close]').addEventListener('click', () => menu.close());
    menu.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const items = [...menu.querySelectorAll('a[href],button:not([disabled]),[tabindex="0"]')]
            .filter(item => item.getClientRects().length);
        const first = items[0], last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault(); first.focus();
        }
    });
    menu.addEventListener('close', () => {
        trigger.setAttribute('aria-expanded', 'false');
        document.documentElement.classList.remove('hub-mobile-menu-open');
    });
    menu.addEventListener('click', event => {
        if (event.target.closest('a')) { menu.close(); return; }
        if (event.target !== menu) return;
        const bounds = menu.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) menu.close();
    });
    mobile.addEventListener('change', () => { if (!mobile.matches && menu.open) menu.close(); });
})();
