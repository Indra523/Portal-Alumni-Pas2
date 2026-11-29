const jobCarousel = document.querySelector('[data-jobs-carousel]');

if (jobCarousel) {
    const track = jobCarousel.querySelector('.home-jobs-track');
    const jobs = Array.from(track.children);
    const previous = jobCarousel.querySelector('[data-jobs-step="-1"]');
    const next = jobCarousel.querySelector('[data-jobs-step="1"]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function updateJobArrows() {
        previous.disabled = track.scrollLeft <= 1;
        next.disabled = track.scrollWidth - track.clientWidth - track.scrollLeft <= 1;
    }

    function moveJobs(direction) {
        if (jobs.length < 2) return;
        const step = jobs[1].offsetLeft - jobs[0].offsetLeft;
        const current = Math.round(track.scrollLeft / step);
        track.scrollTo({ left: (current + direction) * step, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
    }

    track.addEventListener('scroll', updateJobArrows, { passive: true });
    previous.addEventListener('click', () => moveJobs(-1));
    next.addEventListener('click', () => moveJobs(1));
    new ResizeObserver(updateJobArrows).observe(track);
    updateJobArrows();
    jobCarousel.dataset.enhanced = '';
}
