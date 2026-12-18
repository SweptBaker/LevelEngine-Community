(() => {
    'use strict';

    const panel = document.querySelector('[data-hub-push]');
    if (!panel) return;
    const enable = panel.querySelector('[data-push-enable]');
    const disable = panel.querySelector('[data-push-disable]');
    const test = panel.querySelector('[data-push-test]');
    const status = panel.querySelector('[data-push-status]');
    const token = panel.querySelector('[name="csrf"]').value;
    const api = '/hub/api/push';

    async function request(action, subscription) {
        const options = {cache: 'no-store', credentials: 'same-origin'};
        if (action) {
            options.method = 'POST';
            options.body = new URLSearchParams({action, csrf: token});
            if (subscription) options.body.set('subscription', JSON.stringify(subscription));
        }
        const result = await fetch(api, options);
        const data = await result.json();
        if (!result.ok) throw new Error(data.error || 'Nie udało się zmienić ustawień.');
        return data;
    }

    const appleMobile = /iPhone|iPad|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    if (appleMobile && !matchMedia('(display-mode: standalone)').matches && !navigator.standalone) {
        status.textContent = 'Na iPhonie lub iPadzie wybierz „Dodaj do ekranu początkowego”. Otwórz Hub z nowej ikony, zaloguj się i włącz powiadomienia w profilu.';
        return;
    }
    if (!window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        status.textContent = 'Ta przeglądarka nie obsługuje powiadomień systemowych z Huba.';
        return;
    }

    function update(active) {
        enable.hidden = active || Notification.permission === 'denied';
        disable.hidden = !active;
        if (test) test.hidden = !active;
        status.textContent = active
            ? 'Powiadomienia są włączone na tym urządzeniu.'
            : Notification.permission === 'denied'
                ? 'Przeglądarka blokuje powiadomienia. Możesz zmienić zgodę w ustawieniach witryny.'
                : 'Powiadomienia są wyłączone na tym urządzeniu.';
    }

    function explain(code) {
        if (code >= 200 && code < 300) {
            status.textContent = 'Usługa przyjęła powiadomienie testowe. Sprawdź centrum powiadomień urządzenia.';
        } else if (code === 404 || code === 410 || code === 401 || code === 403) {
            status.textContent = 'Usługa odrzuciła subskrypcję (HTTP ' + code + '). Wyłącz i włącz powiadomienia na tym urządzeniu.';
        } else if (code === 0) {
            status.textContent = 'Hosting nie otrzymał odpowiedzi od usługi powiadomień. Spróbuj ponownie za chwilę.';
        } else {
            status.textContent = 'Usługa powiadomień zwróciła HTTP ' + code + '. Spróbuj ponownie za chwilę.';
        }
    }

    async function setup() {
        const [config] = await Promise.all([
            request(),
            navigator.serviceWorker.register('/hub-worker.js', {scope: '/'}),
        ]);
        const registration = await navigator.serviceWorker.ready;
        let subscription = await registration.pushManager.getSubscription();
        const key = Uint8Array.from(atob(config.key.replace(/-/g, '+').replace(/_/g, '/')), char => char.charCodeAt(0));
        let active = config.enabled && Boolean(subscription) && Notification.permission === 'granted';
        if (config.enabled && !active) await request('unsubscribe');
        update(active);
        if (active && config.last_status !== null && config.last_status !== undefined && (config.last_status < 200 || config.last_status >= 300)) explain(config.last_status);
        test?.addEventListener('click', async () => {
            test.disabled = true;
            try { explain((await request('test')).last_status); }
            catch (error) { status.textContent = error.message || 'Nie udało się wysłać testu.'; }
            finally { test.disabled = false; }
        });
        enable.addEventListener('click', async () => {
            enable.disabled = true;
            try {
                // Call subscribe from the button gesture so iOS can show its permission prompt.
                subscription = subscription || await registration.pushManager.subscribe({
                    userVisibleOnly: true, applicationServerKey: key,
                });
                await request('subscribe', subscription);
                active = true;
                update(active);
            } catch (error) {
                update(active);
                if (Notification.permission !== 'denied') {
                    status.textContent = error.name === 'NotAllowedError'
                        ? 'Aby włączyć powiadomienia, zaakceptuj pytanie przeglądarki.'
                        : (error.message || 'Nie udało się włączyć powiadomień.');
                }
            } finally {
                enable.disabled = false;
            }
        });
        disable.addEventListener('click', async () => {
            disable.disabled = true;
            try {
                await request('unsubscribe');
                active = false;
                if (subscription) {
                    try { await subscription.unsubscribe(); } catch {}
                    subscription = null;
                }
                update(active);
            } catch (error) {
                status.textContent = error.message || 'Nie udało się wyłączyć powiadomień.';
            } finally {
                disable.disabled = false;
            }
        });
    }

    setup().catch(error => {
        status.textContent = error.message || 'Ustawienia powiadomień są chwilowo niedostępne.';
    });
})();
