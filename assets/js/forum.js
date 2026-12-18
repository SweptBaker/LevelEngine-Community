(() => {
    'use strict';

    for (const field of document.querySelectorAll('[data-lf-field]')) {
        const form = field.closest('form');
        const textarea = field.querySelector('textarea');
        const toolbar = field.querySelector('[data-lf-toolbar]');
        const button = field.querySelector('[data-lf-preview-toggle]');
        const status = field.querySelector('[data-lf-preview-status]');
        const preview = field.querySelector('[data-lf-preview]');
        const rendered = field.querySelector('[data-lf-preview-html]');
        let request = null;

        function closePreview() {
            request?.abort();
            request = null;
            preview.hidden = true;
            rendered.replaceChildren();
            status.hidden = true;
            button.disabled = false;
            button.textContent = 'Podgląd';
            button.setAttribute('aria-expanded', 'false');
        }

        toolbar.hidden = false;
        button.hidden = false;
        textarea.addEventListener('input', closePreview);

        toolbar.addEventListener('click', event => {
            const control = event.target.closest('[data-lf-snippet]');
            if (!control) return;
            const marker = /\{([^{}]*)\}/.exec(control.dataset.lfSnippet);
            if (!marker) return;

            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selection = textarea.value.slice(start, end);
            const snippet = control.dataset.lfSnippet;
            const inserted = selection || marker[1];
            const replacement = snippet.slice(0, marker.index) + inserted + snippet.slice(marker.index + marker[0].length);
            if (textarea.value.length - selection.length + replacement.length > textarea.maxLength) return;

            textarea.setRangeText(replacement, start, end, 'select');
            const editable = control.dataset.lfSelect;
            const caret = editable ? snippet.indexOf(editable) : marker.index;
            textarea.focus();
            textarea.setSelectionRange(start + caret, start + caret + (editable || inserted).length);
            textarea.dispatchEvent(new Event('input', {bubbles: true}));
            const menu = control.closest('details');
            if (menu) menu.open = false;
        });

        button.addEventListener('click', async () => {
            if (!preview.hidden) {
                closePreview();
                return;
            }

            const data = new URLSearchParams();
            data.set('action', 'bbcode_preview');
            data.set('csrf', form.elements.namedItem('csrf').value);
            data.set('body', textarea.value);
            const current = new AbortController();
            request = current;
            button.disabled = true;
            status.textContent = 'Wczytuję podgląd…';
            status.hidden = false;

            try {
                const response = await fetch('/forum', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {Accept: 'application/json'},
                    body: data,
                    signal: current.signal
                });
                const result = await response.json();
                if (request !== current) return;
                if (!response.ok || typeof result.html !== 'string') {
                    throw new Error(result.error || 'Nie udało się otworzyć podglądu.');
                }

                rendered.innerHTML = result.html;
                preview.hidden = false;
                status.hidden = true;
                button.textContent = 'Ukryj podgląd';
                button.setAttribute('aria-expanded', 'true');
            } catch (error) {
                if (request === current) {
                    status.textContent = error instanceof SyntaxError || error instanceof TypeError
                        ? 'Nie udało się otworzyć podglądu.'
                        : error.message;
                }
            } finally {
                if (request === current) {
                    request = null;
                    button.disabled = false;
                }
            }
        });
    }
})();
