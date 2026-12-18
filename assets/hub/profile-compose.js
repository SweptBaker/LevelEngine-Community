(() => {
    'use strict';

    const face = document.querySelector('[data-levelface-link]');
    const dialog = document.querySelector('[data-levelface-dialog]');
    if (face && dialog?.showModal) {
        face.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (!dialog.open) dialog.showModal();
            dialog.querySelector('input[type=file]')?.click();
        });
        dialog.addEventListener('close', () => face.focus({preventScroll: true}));
        if (dialog.hasAttribute('data-open-on-error')) dialog.showModal();
    }

    const composer = document.querySelector('[data-feed-composer]');
    if (!composer) return;
    const form = composer.querySelector('form');
    const body = form.elements.body;
    const image = form.elements.image;
    const sharedTopic = form.elements.share_topic;
    const counter = form.querySelector('[data-feed-count]');
    const status = form.querySelector('[data-feed-status]');
    const preview = form.querySelector('[data-feed-preview]');
    const img = form.querySelector('[data-feed-image]');
    const submit = form.querySelector('button[type=submit]');
    let previewUrl = '';

    function updateCount() {
        counter.textContent = body.value.length + ' / ' + body.maxLength;
        counter.hidden = false;
    }
    function showStatus(message) {
        status.textContent = message;
        status.hidden = !message;
    }
    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = '';
        img.removeAttribute('src');
        preview.hidden = true;
    }
    function showImage() {
        clearPreview();
        showStatus('');
        const file = image.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024 || (file.type && !/^image\/(jpeg|png|webp|gif)$/.test(file.type))) {
            image.value = '';
            showStatus('Wybierz zdjęcie JPG, PNG, WebP lub GIF do 5 MB.');
            return;
        }
        previewUrl = URL.createObjectURL(file);
        img.src = previewUrl;
        preview.hidden = false;
    }
    body.addEventListener('input', updateCount);
    form.querySelector('[data-clear-topic]')?.addEventListener('click', () => {
        sharedTopic.value = '';
        form.querySelector('[data-topic-draft]').hidden = true;
        body.required = true;
        body.placeholder = 'Co słychać? Użyj @nick, aby oznaczyć gracza.';
        body.focus();
    });
    image.addEventListener('change', showImage);
    form.querySelector('[data-feed-remove]').addEventListener('click', () => {
        image.value = '';
        clearPreview();
        showStatus('');
        image.focus();
    });
    img.addEventListener('error', () => {
        clearPreview();
        image.value = '';
        showStatus('Nie udało się wyświetlić podglądu. Wybierz inny plik.');
    });
    form.addEventListener('submit', event => {
        if (submit.disabled) { event.preventDefault(); return; }
        if (!body.value.trim() && !sharedTopic?.value) {
            event.preventDefault();
            showStatus('Wpisz treść posta.');
            body.focus();
            return;
        }
        submit.disabled = true;
        showStatus('Publikowanie wpisu…');
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        submit.disabled = false;
        showStatus('');
    });
    composer.addEventListener('toggle', () => {
        if (composer.open && document.activeElement === composer.querySelector('summary')) body.focus();
    });
    updateCount();
    if (image.files.length) showImage();
})();
