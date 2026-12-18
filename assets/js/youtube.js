(() => {
    'use strict';
    document.addEventListener('click', event => {
        const button = event.target.closest?.('button[data-le-youtube]');
        if (!button) return;
        const id = button.dataset.leYoutube;
        if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
        const start = Math.max(0, Math.min(86400, Number.parseInt(button.dataset.start, 10) || 0));
        const iframe = document.createElement('iframe');
        iframe.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&playsinline=1${start ? `&start=${start}` : ''}`;
        iframe.title = 'Odtwarzacz YouTube';
        iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        iframe.allowFullscreen = true;
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        button.replaceWith(iframe);
        iframe.focus();
    });
})();
