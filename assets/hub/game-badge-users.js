(() => {
    'use strict';
    const input = document.getElementById('lgb-player-login');
    const list = document.getElementById('lgb-player-options');
    if (!input || !list || typeof fetch !== 'function' || typeof AbortController !== 'function') return;
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');
    let timer, pending, selected = -1;
    let options = [];

    function close() {
        clearTimeout(timer);
        timer = undefined;
        pending?.abort();
        pending = null;
        list.hidden = true;
        list.replaceChildren();
        options = [];
        selected = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    function choose(option) {
        input.value = option.textContent;
        close();
        input.focus();
    }

    function highlight(index) {
        options[selected]?.setAttribute('aria-selected', 'false');
        selected = index;
        options[index].setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', options[index].id);
        options[index].scrollIntoView?.({block: 'nearest'});
    }

    input.addEventListener('input', () => {
        close();
        const q = input.value.trim();
        if (!/^[a-z0-9_]{2,50}$/i.test(q)) return;
        timer = setTimeout(async () => {
            timer = undefined;
            const request = new AbortController();
            pending = request;
            try {
                const response = await fetch('/admin/game-badge-users.php?q=' + encodeURIComponent(q), {
                    credentials: 'same-origin', cache: 'no-store', signal: request.signal
                });
                if (!response.ok) return;
                const data = await response.json();
                if (pending !== request || input.value.trim() !== q || document.activeElement !== input ||
                    data.ok !== true || !Array.isArray(data.usernames)) return;
                for (const username of data.usernames.slice(0, 10)) {
                    if (typeof username !== 'string' || !username.toLowerCase().startsWith(q.toLowerCase())) continue;
                    const option = document.createElement('li');
                    option.id = 'lgb-player-option-' + options.length;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.textContent = username;
                    // Keep input focus for mouse selection; other pointer types use click.
                    option.addEventListener('mousedown', event => event.preventDefault());
                    option.addEventListener('click', () => choose(option));
                    options.push(option);
                    list.append(option);
                }
                if (options.length) {
                    list.hidden = false;
                    input.setAttribute('aria-expanded', 'true');
                }
            } catch (_) {
                // A failed search still leaves exact login entry available.
            } finally {
                if (pending === request) pending = null;
            }
        }, 160);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape' && (!list.hidden || pending || timer !== undefined)) {
            event.preventDefault();
            close();
        } else if (options.length && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
            event.preventDefault();
            const next = event.key === 'ArrowDown'
                ? (selected + 1) % options.length
                : selected <= 0 ? options.length - 1 : selected - 1;
            highlight(next);
        } else if (event.key === 'Enter' && selected >= 0) {
            event.preventDefault();
            choose(options[selected]);
        }
    });
    input.addEventListener('blur', close);
})();
