(() => {
    'use strict';
    const popup = document.createElement('div');
    popup.id = 'hub-mention-suggestions';
    popup.className = 'mention-suggestions';
    popup.setAttribute('role', 'listbox');
    popup.setAttribute('aria-label', 'Gracze do oznaczenia');
    popup.hidden = true;
    document.body.append(popup);

    let prompt, options = [], active = 0, timer, request;

    function close() {
        clearTimeout(timer);
        request?.abort();
        prompt?.field.removeAttribute('aria-activedescendant');
        prompt = null;
        options = [];
        popup.hidden = true;
    }

    function part(field) {
        const end = field.selectionStart;
        if (end !== field.selectionEnd) return null;
        const token = field.value.slice(0, end).match(/(?<![\p{L}\p{N}_.%+@-])@([a-z0-9_]{2,50})$/iu);
        if (!token) return null;
        const suffix = field.value.slice(end).match(/^[a-z0-9_]*/i)[0];
        return {field, query: token[1], start: end - token[0].length, end: end + suffix.length};
    }

    function highlight(next) {
        active = (next + options.length) % options.length;
        for (let i = 0; i < options.length; i++) popup.children[i].setAttribute('aria-selected', String(i === active));
        prompt.field.setAttribute('aria-activedescendant', popup.children[active].id);
        popup.children[active].scrollIntoView({block: 'nearest'});
    }

    function select(index) {
        const {field, start, end} = prompt;
        const player = options[index];
        const after = field.value.slice(end);
        field.setRangeText('@' + player.nick + (!after || /^\w/.test(after) ? ' ' : ''), start, end, 'end');
        close();
        field.dispatchEvent(new Event('input', {bubbles: true}));
    }

    function layout(field) {
        const rect = field.getBoundingClientRect();
        const width = Math.min(Math.max(200, rect.width), 300, window.innerWidth - 16);
        popup.style.width = width + 'px';
        popup.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px';
        const above = window.innerHeight - rect.bottom < Math.min(popup.offsetHeight + 6, 140) && rect.top > window.innerHeight - rect.bottom;
        popup.style.top = (above ? Math.max(6, rect.top - popup.offsetHeight - 5) : rect.bottom + 5) + 'px';
    }

    document.addEventListener('input', event => {
        const field = event.target;
        if (!field.matches('textarea[data-mention]')) return;
        close();
        if (event.isComposing || !(prompt = part(field))) return;
        field.setAttribute('aria-autocomplete', 'list');
        field.setAttribute('aria-controls', popup.id);
        const expected = prompt;
        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const response = await fetch('/hub/api/oznaczenia?q=' + encodeURIComponent(expected.query), {cache: 'no-store', signal: request.signal});
                if (!response.ok) return;
                const {players} = await response.json();
                const current = part(field);
                if (prompt !== expected || document.activeElement !== field || current?.start !== expected.start || current?.query !== expected.query || !players.length) return;
                options = players;
                popup.replaceChildren(...players.map((player, index) => {
                    const option = document.createElement('div');
                    option.id = popup.id + '-' + index;
                    option.setAttribute('role', 'option');
                    option.textContent = player.name === player.nick ? '@' + player.nick : player.name + ' · @' + player.nick;
                    option.addEventListener('mousedown', event => event.preventDefault());
                    option.addEventListener('click', () => select(index));
                    return option;
                }));
                popup.hidden = false;
                layout(field);
                highlight(0);
            } catch {}
        }, 160);
    });

    document.addEventListener('keydown', event => {
        if (popup.hidden || prompt?.field !== event.target || event.isComposing) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(active + (event.key === 'ArrowDown' ? 1 : -1));
        } else if (event.key === 'Enter' && !event.ctrlKey && !event.shiftKey) {
            event.preventDefault();
            select(active);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) close();
    });
    document.addEventListener('pointerdown', event => { if (!popup.contains(event.target)) close(); });
    document.addEventListener('focusout', event => { if (prompt?.field === event.target) close(); });
    window.addEventListener('resize', close);
    window.addEventListener('scroll', event => { if (event.target !== popup) close(); }, true);
})();
