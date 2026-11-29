const carousel = document.querySelector('.portal-carousel');

if (carousel) {
    const stage = carousel.querySelector('.portal-carousel-stage');
    const photos = Array.from(stage.querySelectorAll('.portal-carousel-photo'));
    const dots = Array.from(carousel.querySelectorAll('[data-index]'));
    const status = carousel.querySelector('[role="status"]');
    let current = 0;
    let swipeStart = null;

    function showPhoto(index) {
        current = (index + photos.length) % photos.length;
        const positions = {
            [(current + photos.length - 1) % photos.length]: 'previous',
            [(current + 1) % photos.length]: 'next',
            [current]: 'current',
        };
        photos.forEach((photo, position) => {
            const active = position === current;
            photo.dataset.position = positions[position] ?? 'hidden';
            if (active) photo.removeAttribute('aria-hidden');
            else photo.setAttribute('aria-hidden', 'true');
            if (active) dots[position].setAttribute('aria-current', 'true');
            else dots[position].removeAttribute('aria-current');
        });
        const photo = photos[current];
        const image = photo.querySelector('img');
        status.textContent = `Foto ${current + 1} dari ${photos.length}. ${image.hidden ? 'Foto tidak tersedia' : image.alt}`;
    }

    for (const photo of photos) {
        const image = photo.querySelector('img');
        const showFallback = () => {
            image.hidden = true;
            photo.querySelector('.portal-carousel-fallback').hidden = false;
        };
        image.addEventListener('error', showFallback, { once: true });
        if (image.complete && !image.naturalWidth) showFallback();
    }

    for (const button of stage.querySelectorAll('[data-step]')) {
        button.addEventListener('click', () => showPhoto(current + Number(button.dataset.step)));
    }
    for (const dot of dots) {
        dot.addEventListener('click', () => showPhoto(Number(dot.dataset.index)));
    }
    carousel.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        showPhoto(current + (event.key === 'ArrowLeft' ? -1 : 1));
    });
    stage.addEventListener('pointerdown', event => {
        if (event.pointerType !== 'touch' || !event.isPrimary || event.target.closest('button')) return;
        swipeStart = { x: event.clientX, y: event.clientY };
    });
    stage.addEventListener('pointerup', event => {
        if (!swipeStart || event.pointerType !== 'touch' || !event.isPrimary) return;
        const x = event.clientX - swipeStart.x;
        const y = event.clientY - swipeStart.y;
        swipeStart = null;
        if (Math.abs(x) > 40 && Math.abs(x) > Math.abs(y)) showPhoto(current + (x < 0 ? 1 : -1));
    });
    stage.addEventListener('pointercancel', () => { swipeStart = null; });
    carousel.dataset.enhanced = '';
}
