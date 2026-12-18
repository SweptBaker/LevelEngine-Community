(() => {
    'use strict';

    const search = document.querySelector('[data-inbox-search]');
    if (!search) return;

    const input = search.querySelector('input');
    const noMatches = document.querySelector('[data-inbox-empty]');
    const normalize = value => value.trim().toLocaleLowerCase('pl');
    const conversations = Array.from(document.querySelectorAll('[data-inbox-player]'), row => ({
        row,
        name: normalize(row.dataset.inboxPlayer)
    }));

    function filter() {
        const query = normalize(input.value);
        let hasMatch = false;
        for (const {row, name} of conversations) {
            row.hidden = !name.includes(query);
            if (!row.hidden) hasMatch = true;
        }
        noMatches.hidden = hasMatch;
    }

    search.hidden = false;
    input.addEventListener('input', filter);
    window.addEventListener('pageshow', filter);
})();
