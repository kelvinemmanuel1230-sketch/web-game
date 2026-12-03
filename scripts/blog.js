// Mejoras progresivas del blog: contador, vista previa de imágenes y lightbox.

(() => {
    const MAX_IMAGES = 3;
    const MAX_BYTES = 2 * 1024 * 1024;

    const form = document.querySelector('[data-post-form]');
    const bodyField = document.querySelector('[data-post-body]');
    const counter = document.querySelector('[data-post-counter]');
    const fileInput = document.querySelector('[data-post-images]');
    const previews = document.querySelector('[data-post-previews]');
    const altFields = document.querySelector('[data-post-alt-fields]');

    const updateCounter = () => {
        if (!bodyField || !counter) return;
        counter.textContent = String(bodyField.value.length);
    };

    bodyField?.addEventListener('input', updateCounter);
    updateCounter();

    let previewUrls = [];
    const clearPreviews = () => {
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];
        if (previews) previews.replaceChildren();
        if (altFields) altFields.replaceChildren();
    };

    const showStatus = (message, isError = false) => {
        if (!previews) return;
        let status = previews.querySelector('[data-post-preview-status]');
        if (!status) {
            status = document.createElement('p');
            status.dataset.postPreviewStatus = '1';
            status.className = 'post-form__status';
            previews.prepend(status);
        }
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    fileInput?.addEventListener('change', () => {
        clearPreviews();
        if (!(fileInput instanceof HTMLInputElement)) return;

        let files = Array.from(fileInput.files || []);
        let invalid = false;

        if (files.length > MAX_IMAGES) {
            files = files.slice(0, MAX_IMAGES);
            invalid = true;
            showStatus('Puedes adjuntar como máximo ' + MAX_IMAGES + ' imágenes. Se usarán las primeras.', true);
        }

        const oversized = files.filter((file) => file.size > MAX_BYTES);
        if (oversized.length > 0) {
            invalid = true;
            showStatus('Cada imagen debe pesar como máximo 2 MB.', true);
        }

        try {
            const transfer = new DataTransfer();
            files.forEach((file) => transfer.items.add(file));
            fileInput.files = transfer.files;
        } catch {
            // Si el navegador no permite reescribir la lista, el servidor valida igualmente.
        }

        fileInput.setCustomValidity(invalid && oversized.length > 0 ? 'Cada imagen debe pesar como máximo 2 MB.' : '');

        if (!previews || !altFields) return;

        files.forEach((file, index) => {
            previewUrls.push(URL.createObjectURL(file));

            const figure = document.createElement('figure');
            figure.className = 'post-form__preview';

            const image = document.createElement('img');
            image.src = previewUrls[previewUrls.length - 1];
            image.alt = '';
            image.width = 96;
            image.height = 96;
            image.loading = 'lazy';

            const caption = document.createElement('figcaption');
            caption.textContent = file.name;

            figure.append(image, caption);
            previews.append(figure);

            const field = document.createElement('div');
            field.className = 'field post-form__alt';

            const label = document.createElement('label');
            label.className = 'field__label';
            const inputId = 'post-alt-' + index;
            label.htmlFor = inputId;
            label.textContent = 'Texto alternativo de la imagen ' + (index + 1) + ' (opcional)';

            const input = document.createElement('input');
            input.type = 'text';
            input.id = inputId;
            input.name = 'alt[]';
            input.maxLength = 255;
            input.placeholder = 'Describe la imagen para quien no puede verla';

            field.append(label, input);
            altFields.append(field);
        });

        if (files.length > 0 && !invalid) {
            showStatus(files.length + ' de ' + MAX_IMAGES + ' imágenes listas para publicar.');
        }
    });

    form?.addEventListener('submit', () => {
        const submit = form.querySelector('button[type="submit"]');
        if (submit instanceof HTMLButtonElement) {
            submit.disabled = true;
            submit.textContent = 'Publicando…';
        }
    });

    // Pausa y reanudación de imágenes animadas usando el frame actual.
    const pauseMedia = (figure, automatic = false) => {
        const image = figure.querySelector('img');
        const button = figure.querySelector('[data-media-pause]');
        if (!(image instanceof HTMLImageElement) || !(button instanceof HTMLButtonElement)) return;
        if (figure.classList.contains('is-paused')) return;

        if (!image.complete || image.naturalWidth === 0) {
            image.addEventListener('load', () => pauseMedia(figure, automatic), { once: true });
            return;
        }

        image.dataset.originalSrc = image.getAttribute('src') || image.src;

        const canvas = document.createElement('canvas');
        canvas.width = image.naturalWidth;
        canvas.height = image.naturalHeight;
        canvas.className = 'post-media__canvas';
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', image.alt || 'Imagen animada en pausa');

        const context = canvas.getContext('2d');
        if (!context) return;
        context.drawImage(image, 0, 0);

        const holder = image.parentElement;
        if (!holder) return;
        holder.insertBefore(canvas, image);
        figure.classList.add('is-paused');
        image.classList.add('is-paused-image');
        button.setAttribute('aria-pressed', 'true');
        button.textContent = automatic ? 'Ver animación' : 'Reanudar animación';
    };

    const resumeMedia = (figure) => {
        const image = figure.querySelector('img');
        const button = figure.querySelector('[data-media-pause]');
        if (!(image instanceof HTMLImageElement) || !(button instanceof HTMLButtonElement)) return;

        figure.querySelector('.post-media__canvas')?.remove();
        figure.classList.remove('is-paused');
        image.classList.remove('is-paused-image');

        const original = image.dataset.originalSrc;
        if (original) {
            image.src = '';
            image.src = original;
        }

        button.setAttribute('aria-pressed', 'false');
        button.textContent = 'Pausar animación';
    };

    document.querySelectorAll('[data-post-media]').forEach((figure) => {
        const button = figure.querySelector('[data-media-pause]');
        if (!button) return;
        button.addEventListener('click', () => {
            if (figure.classList.contains('is-paused')) resumeMedia(figure);
            else pauseMedia(figure);
        });
    });

    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const reduceMotion = () => motionQuery.matches
        || document.body.classList.contains('a11y-reduce-motion');

    const pauseAnimatedMedia = () => {
        if (!reduceMotion()) return;
        document.querySelectorAll('[data-post-media].is-animated').forEach((figure) => {
            if (!figure.classList.contains('is-paused')) pauseMedia(figure, true);
        });
    };

    let reduceMotionWasOn = reduceMotion();
    pauseAnimatedMedia();

    const handleMotionPreference = () => {
        const isOn = reduceMotion();
        if (isOn && !reduceMotionWasOn) pauseAnimatedMedia();
        reduceMotionWasOn = isOn;
    };

    motionQuery.addEventListener('change', handleMotionPreference);

    // La opción de accesibilidad se puede activar con la página ya abierta.
    new MutationObserver(handleMotionPreference).observe(document.body, {
        attributes: true,
        attributeFilter: ['class'],
    });

    // Lightbox accesible para ampliar las imágenes.
    const dialog = document.querySelector('[data-lightbox-dialog]');
    if (dialog instanceof HTMLDialogElement) {
        const lightboxImage = dialog.querySelector('[data-lightbox-img]');
        const closeButton = dialog.querySelector('[data-lightbox-close]');
        let trigger = null;

        document.querySelectorAll('[data-lightbox]').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (!(lightboxImage instanceof HTMLImageElement)) return;
                event.preventDefault();
                trigger = link;
                lightboxImage.src = link.getAttribute('data-lightbox-src') || link.getAttribute('href') || '';
                lightboxImage.alt = link.getAttribute('data-lightbox-alt') || '';
                dialog.showModal();
                requestAnimationFrame(() => closeButton?.focus());
            });
        });

        closeButton?.addEventListener('click', () => dialog.close());

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });

        dialog.addEventListener('close', () => {
            lightboxImage?.removeAttribute('src');
            if (trigger instanceof HTMLElement) trigger.focus();
            trigger = null;
        });
    }
})();
