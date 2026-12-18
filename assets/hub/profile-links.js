(() => {
    'use strict';
    const tab = document.querySelector('[data-profile-settings]');
    if (!tab) return;
    const settingsAnchors = new Set([
        '#ustawienia', '#edycja', '#dane-gracza', '#avatar-podpis',
        '#prywatnosc', '#powiadomienia', '#polaczone-konta', '#bezpieczenstwo',
    ]);
    function openMovedSection() {
        if (settingsAnchors.has(location.hash)) location.replace(tab.getAttribute('href') + location.hash);
    }
    openMovedSection();
    window.addEventListener('hashchange', openMovedSection);
})();
