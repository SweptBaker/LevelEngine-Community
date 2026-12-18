(() => {
    'use strict';
    const container = document.querySelector('[data-avatar-crop]');
    if (!container || !window.DataTransfer || !window.File || !window.HTMLCanvasElement?.prototype.toBlob) return;

    const form = container.closest('form');
    const input = container.querySelector('input[type="file"]');
    const editor = container.querySelector('[data-avatar-editor]');
    const canvas = editor.querySelector('canvas');
    const context = canvas.getContext('2d');
    if (!context) return;
    const status = container.querySelector('[data-avatar-status]');
    const zoom = editor.querySelector('[data-zoom]');
    const horizontal = editor.querySelector('[data-x]');
    const vertical = editor.querySelector('[data-y]');
    const size = canvas.width;
    let image, source, drag, encoding = false, prepared;

    function say(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    function dimensions() {
        const scale = size / Math.min(image.naturalWidth, image.naturalHeight) * Number(zoom.value);
        return {width: image.naturalWidth * scale, height: image.naturalHeight * scale};
    }

    function draw() {
        if (!image) return;
        const {width, height} = dimensions();
        horizontal.disabled = width <= size;
        vertical.disabled = height <= size;
        context.clearRect(0, 0, size, size);
        context.drawImage(image, (size - width) * Number(horizontal.value) / 100,
            (size - height) * Number(vertical.value) / 100, width, height);
    }

    function reset() {
        zoom.value = '1';
        horizontal.value = vertical.value = '50';
        draw();
    }

    function cancel() {
        input.value = '';
        source = image = prepared = drag = null;
        editor.hidden = true;
        say('');
    }

    input.addEventListener('change', () => {
        source = input.files[0];
        image = prepared = drag = null;
        editor.hidden = true;
        say('');
        if (!source) return;
        if (source.size > 3145728 || !/^image\/(jpeg|png|webp|gif)$/.test(source.type)) {
            cancel();
            say('Wybierz zdjęcie JPG, PNG, WebP lub GIF do 3 MB.');
            return;
        }

        const file = source;
        const preview = new Image();
        const url = URL.createObjectURL(file);
        say('Wczytywanie zdjęcia…');
        preview.onload = () => {
            URL.revokeObjectURL(url);
            if (source !== file) return;
            if (!preview.naturalWidth || preview.naturalWidth * preview.naturalHeight > 25000000) {
                cancel();
                say('Wybierz zdjęcie o rozdzielczości do 25 megapikseli.');
                return;
            }
            image = preview;
            editor.hidden = false;
            say(file.type === 'image/gif' ? 'Przycięty GIF zostanie zapisany jako nieruchomy avatar.' : '');
            reset();
        };
        preview.onerror = () => {
            URL.revokeObjectURL(url);
            if (source !== file) return;
            cancel();
            say('Nie udało się otworzyć zdjęcia. Wybierz inny plik.');
        };
        preview.src = url;
    });

    for (const slider of [zoom, horizontal, vertical]) slider.addEventListener('input', draw);
    editor.querySelector('[data-avatar-reset]').addEventListener('click', reset);
    container.querySelector('[data-avatar-cancel]').addEventListener('click', cancel);
    canvas.addEventListener('pointerdown', event => {
        if (!image || !event.isPrimary || event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        drag = {id: event.pointerId, x: event.clientX, y: event.clientY, left: Number(horizontal.value), top: Number(vertical.value)};
    });
    canvas.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId) return;
        const {width, height} = dimensions();
        const pixels = size / canvas.getBoundingClientRect().width;
        const offset = (start, distance, overflow) => Math.max(0, Math.min(100, start - distance * pixels * 100 / overflow));
        if (width > size) horizontal.value = offset(drag.left, event.clientX - drag.x, width - size);
        if (height > size) vertical.value = offset(drag.top, event.clientY - drag.y, height - size);
        draw();
    });
    canvas.addEventListener('lostpointercapture', () => { drag = null; });

    form.addEventListener('submit', async event => {
        if (!source || prepared === input.files[0]) return;
        event.preventDefault();
        if (encoding || !image) return;
        const original = source;
        encoding = true;
        try {
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
            if (source !== original) return;
            if (!blob) throw new Error();
            const files = new DataTransfer();
            prepared = new File([blob], 'avatar.png', {type: 'image/png'});
            files.items.add(prepared);
            input.files = files.files;
            prepared = input.files[0];
            form.requestSubmit(event.submitter || undefined);
        } catch {
            say('Nie udało się przygotować avatara. Wybierz zdjęcie ponownie.');
        } finally {
            encoding = false;
        }
    });
})();
