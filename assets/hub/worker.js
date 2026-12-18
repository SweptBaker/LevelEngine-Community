'use strict';

self.addEventListener('install', event => { event.waitUntil(self.skipWaiting()); });
self.addEventListener('activate', event => { event.waitUntil(self.clients.claim()); });

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);
    if (!lghOffline || event.request.mode !== 'navigate' || event.request.method !== 'GET' || url.origin !== self.location.origin
        || (url.pathname !== '/' && url.pathname !== '/hub' && !url.pathname.startsWith('/hub/'))) return;
    event.respondWith(fetch(event.request).catch(() => new Response(
        '<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Brak połączenia</title><style>body{margin:9vh auto;padding:20px;max-width:420px;background:#15151c;color:#f0edf5;font:16px system-ui}a{color:#ffac72}</style><h1>Brak połączenia</h1><p>Połącz się z internetem i odśwież stronę.</p><a href="/">Spróbuj ponownie</a></html>',
        {status: 503, headers: {'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'}}
    )));
});

self.addEventListener('push', event => {
    let notice = {};
    try { notice = event.data?.json() || {}; } catch {}
    const url = typeof notice.url === 'string' && /^\/hub\/powiadomienia\?push=[1-9][0-9]*$/.test(notice.url)
        ? notice.url : '/hub/powiadomienia';
    event.waitUntil(self.registration.showNotification('LevelGame.pl', {
        body: typeof notice.body === 'string' ? notice.body : 'Masz nowe powiadomienie.',
        icon: '/assets/hub/icon-192.png?v=135',
        tag: url, data: {url},
    }));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const path = event.notification.data?.url;
    const url = new URL(typeof path === 'string' && /^\/hub\/powiadomienia(?:\?push=[1-9][0-9]*)?$/.test(path)
        ? path : '/hub/powiadomienia', self.location.origin).href;
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({type: 'window', includeUncontrolled: true});
        const current = windows.find(client => client.url === url);
        if (current) return current.focus();
        return self.clients.openWindow(url);
    })());
});
