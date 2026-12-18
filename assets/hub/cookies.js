(() => {
    'use strict';
    const notice = document.querySelector('[data-cookie-notice]');
    if (!notice) return;

    const key = 'levelgame-cookie-notice';
    try {
        if (localStorage.getItem(key) === '1') return;
    } catch {}

    notice.hidden = false;
    notice.querySelector('button').addEventListener('click', () => {
        try { localStorage.setItem(key, '1'); } catch {}
        notice.hidden = true;
    });
})();
