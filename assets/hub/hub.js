(() => {
    'use strict';

    const webApp = document.body.dataset.pwa === '1';
    const install = document.querySelector('[data-install]');
    const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    if (webApp && 'serviceWorker' in navigator) {
        navigator.serviceWorker.register('/hub-worker.js', {scope: '/'}).catch(() => {});
    } else if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistration('/').then(registration => {
            const worker = registration && (registration.active || registration.waiting || registration.installing);
            if (worker && new URL(worker.scriptURL).pathname === '/hub-worker.js') return registration.update();
        }).catch(() => {});
    }
    if (install && !standalone) {
        let prompt;
        const appleMobile = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (appleMobile) install.hidden = false;
        window.addEventListener('beforeinstallprompt', event => {
            event.preventDefault();
            prompt = event;
            install.hidden = false;
        });
        window.addEventListener('appinstalled', () => { install.hidden = true; });
        install.addEventListener('click', async () => {
            if (prompt) {
                const request = prompt;
                prompt = null;
                install.hidden = true;
                await request.prompt();
            } else {
                document.querySelector('[data-install-help]')?.showModal();
            }
        });
    }

    document.addEventListener('click', async event => {
        const copy = event.target.closest('button[data-copy]');
        if (!copy) return;
        const value = copy.dataset.copy;
        try {
            const label = copy.textContent;
            await navigator.clipboard.writeText(value);
            copy.textContent = 'Skopiowano';
            setTimeout(() => { copy.textContent = label; }, 1400);
        } catch {
            window.prompt('Skopiuj tekst', value);
        }
    });

    const serverCards = [...document.querySelectorAll('[data-hub-server]')];
    if (serverCards.length) setInterval(async () => {
        if (document.hidden) return;
        try {
            const response = await fetch('/server-status.php', {cache:'no-store'});
            if (!response.ok) return;
            const {servers} = await response.json();
            if (!Array.isArray(servers)) return;
            const states = new Map(servers.map(server => [String(server.id), server]));
            for (const card of serverCards) {
                const server = states.get(card.dataset.hubServer);
                if (!server) continue;
                const online = server.status === 'online';
                const label = server.status_label || 'Brak danych';
                const count = `${server.players} / ${server.max_players}`;
                card.querySelector('[data-dot]')?.classList.toggle('online', online);
                const status = card.querySelector('[data-status]');
                const players = card.querySelector('[data-players]');
                const summary = card.querySelector('[data-status-summary]');
                if (status) status.textContent = label;
                if (players) players.textContent = online ? ` · ${count}` : '';
                if (summary) summary.textContent = online ? count : label;
            }
        } catch { /* The initial status remains visible until the next refresh. */ }
    }, 25000);

    const noticeCount = document.querySelector('[data-notices-count]');
    const presence = document.querySelector('[data-hub-presence]');
    if (noticeCount) setInterval(async () => {
        if (document.hidden) return;
        try {
            const response = await fetch('/hub/api/powiadomienia'+(presence?'?obecnosc=1':''), {cache:'no-store', credentials:'same-origin'});
            if (!response.ok) return;
            const {unread,online,friends_html}=await response.json();
            if (presence && Number.isInteger(online) && typeof friends_html === 'string') {
                presence.querySelector('[data-online-count]').textContent = String(online);
                const friends = presence.querySelector('[data-online-friends]');
                if (!friends.contains(document.activeElement)) friends.innerHTML = friends_html;
            }
            if (Number.isInteger(unread) && unread >= 0) {
                noticeCount.textContent = unread;
                noticeCount.hidden = unread === 0;
            }
        } catch { /* Try again when the next refresh runs. */ }
    }, 25000);

})();
