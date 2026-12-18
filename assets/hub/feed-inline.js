(() => {
    'use strict';

    function quote(form, input, id, author = '', text = '') {
        if (!form) return;
        const draft = form.querySelector('[data-quote-draft]');
        const field = form.elements[input];
        if (!draft || !field) return;
        field.value = id || '0';
        draft.querySelector('[data-quote-author]').textContent = author;
        draft.querySelector('[data-quote-text]').textContent = text;
        draft.hidden = !id;
    }
    function quoteEntry(form, input, source, id) {
        quote(form, input, id, source.querySelector('.byline a')?.textContent || '',
            (source.querySelector('[data-feed-entry-body]')?.textContent || '').trim().slice(0, 240));
    }
    function plainClick(event) {
        return !event.defaultPrevented && event.button === 0 && !event.ctrlKey
            && !event.metaKey && !event.shiftKey && !event.altKey;
    }
    async function request(post, cursor = 0, form) {
        const endpoint = '/hub/api/komentarze?' + new URLSearchParams({id: post, before: String(cursor)});
        const response = await fetch(endpoint, {
            method: form ? 'POST' : 'GET', body: form ? new FormData(form) : undefined,
            credentials: 'same-origin', cache: 'no-store', signal: typeof AbortSignal.timeout === 'function' ? AbortSignal.timeout(8000) : undefined,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.error || 'Nie udało się zapisać zmian.');
        return data;
    }
    function show(element, message) {
        if (element) {
            element.textContent = message;
            element.hidden = !message;
        }
    }

    const composer = document.querySelector('[data-feed-composer]');
    composer?.addEventListener('click', event => {
        if (event.target.closest('[data-clear-quote]')) quote(composer.querySelector('form'), 'quote_post', 0);
    });
    for (const article of document.querySelectorAll('[data-feed-post]')) {
        const post = article.dataset.feedPost;
        const panel = article.querySelector('details[data-comments]');
        const content = panel?.querySelector('[data-comment-content]');
        const opener = article.querySelector('[data-open-comments]');
        const commentCount = article.querySelector('[data-comments-count]');
        const feedback = article.querySelector('[data-feed-feedback]');
        const like = article.querySelector('[data-feed-like]');
        let busy = false, before = Number(content?.dataset.before || 0);

        async function refresh(cursor = 0, form = null, focus = false) {
            if (!content || busy) return;
            busy = true;
            show(feedback, '');
            content.setAttribute('aria-busy', 'true');
            const previous = content.querySelector('.inline-compose');
            const preserve = previous && previous !== form ? {
                body: previous.elements.body.value,
                id: Number(previous.elements.quote_comment.value),
                author: previous.querySelector('[data-quote-author]')?.textContent,
                text: previous.querySelector('[data-quote-text]')?.textContent,
            } : null;
            try {
                const result = await request(post, cursor, form);
                if (typeof result.html === 'string') {
                    content.innerHTML = result.html;
                    commentCount.textContent = String(result.count);
                    content.dataset.commentsReady = '1';
                    before = result.before;
                    const next = content.querySelector('.inline-compose');
                    if (next && preserve) {
                        next.elements.body.value = preserve.body;
                        quote(next, 'quote_comment', preserve.id, preserve.author, preserve.text);
                    }
                    if (focus || form?.matches('.inline-compose')) next?.elements.body.focus();
                } else if (result.status) {
                    show(content.querySelector('[data-comment-feedback]'), result.status);
                    form?.closest('.report')?.removeAttribute('open');
                }
            } catch (error) {
                const text = error.name === 'TimeoutError' ? 'Połączenie wygasło. Spróbuj ponownie.' : error.message;
                show(content.querySelector('[data-comment-feedback]') || feedback, text);
            } finally {
                busy = false;
                content.removeAttribute('aria-busy');
            }
        }
        opener?.addEventListener('click', event => {
            if (!panel || !plainClick(event)) return;
            event.preventDefault();
            panel.open = !panel.open;
            opener.setAttribute('aria-expanded', String(panel.open));
            if (!panel.open) return;
            if (content.dataset.commentsReady !== '1') refresh(0, null, true);
            else content.querySelector('.inline-compose textarea')?.focus();
        });
        panel?.addEventListener('click', event => {
            const page = event.target.closest('[data-comment-page]');
            const link = event.target.closest('[data-quote-comment]');
            if (page && plainClick(event)) {
                event.preventDefault();
                refresh(Number(page.dataset.commentPage));
            } else if (link && plainClick(event)) {
                const source = link.closest('[data-feed-comment]');
                const reply = panel.querySelector('.inline-compose');
                if (!reply) return;
                event.preventDefault();
                quoteEntry(reply, 'quote_comment', source, Number(source.dataset.feedComment));
                reply.elements.body.focus();
            } else if (event.target.closest('[data-clear-quote]')) {
                quote(panel.querySelector('.inline-compose'), 'quote_comment', 0);
            }
        });
        panel?.addEventListener('submit', event => {
            if (!event.target.matches('[data-inline-form]')) return;
            event.preventDefault();
            refresh(before, event.target);
        });
        article.querySelector('[data-quote-post]')?.addEventListener('click', event => {
            if (!composer || !plainClick(event)) return;
            event.preventDefault();
            const form = composer.querySelector('form');
            quoteEntry(form, 'quote_post', article, Number(post));
            composer.open = true;
            composer.scrollIntoView({block: 'nearest'});
            form.elements.body.focus({preventScroll: true});
        });
        like?.addEventListener('submit', async event => {
            event.preventDefault();
            const button = like.querySelector('button');
            if (button.disabled) return;
            button.disabled = true;
            show(feedback, '');
            try {
                const result = await request(post, 0, like);
                if (typeof result.reacted !== 'boolean' || !Number.isInteger(result.reactions)) {
                    throw new Error('Nie udało się zapisać polubienia.');
                }
                button.setAttribute('aria-pressed', String(result.reacted));
                button.querySelector('[data-like-label]').textContent = result.reacted ? 'Polubiono' : 'Polub';
                button.querySelector('[data-likes]').textContent = String(result.reactions);
                like.elements.action.value = result.reacted ? 'unreact' : 'react';
            } catch (error) {
                show(feedback, error.name === 'TimeoutError' ? 'Spróbuj ponownie za chwilę.' : error.message);
            } finally {
                button.disabled = false;
            }
        });
    }
})();
