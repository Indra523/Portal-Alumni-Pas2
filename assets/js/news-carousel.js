/**
 * Carousel Sorotan Berita Gaya MSN
 * Menggunakan scroll-snap bawaan, scrollend fallback, dan penyeimbang loop yang ramah aksesibilitas.
 */
(() => {
    const carousels = document.querySelectorAll('[data-news-carousel]');
    if (!carousels.length) return;

    const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    carousels.forEach((root) => {
        const track = root.querySelector('.news-msn-track');
        const slides = track ? Array.from(track.querySelectorAll('.news-msn-slide')) : [];
        const prevBtn = root.querySelector('[data-direction="previous"]');
        const nextBtn = root.querySelector('[data-direction="next"]');
        const dotsNav = root.querySelector('.news-msn-dots');
        const statusEl = root.querySelector('[data-carousel-status]');
        const counterEl = root.querySelector('[data-carousel-counter]');

        if (!track || slides.length === 0) return;

        if (slides.length === 1) {
            if (prevBtn) prevBtn.hidden = true;
            if (nextBtn) nextBtn.hidden = true;
            if (dotsNav) dotsNav.hidden = true;
            return;
        }

        const dots = [];
        if (dotsNav) {
            dotsNav.innerHTML = '';
            slides.forEach((slide, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'news-msn-dot';
                btn.setAttribute('aria-label', slide.dataset.markerName || `Buka slide ${idx + 1}`);
                btn.setAttribute('aria-current', idx === 0 ? 'true' : 'false');
                btn.addEventListener('click', () => goToIndex(idx, true));
                dotsNav.appendChild(btn);
                dots.push(btn);
            });
        }

        let currentIdx = 0;
        let lastSettledIdx = 0;
        let pendingTarget = null;
        let scrollRaf = null;
        let scrollDebounce = null;
        let autoTimer = null;

        const nearestSlideIndex = () => {
            const trackCenter = track.scrollLeft + track.clientWidth / 2;
            let bestIdx = 0;
            let bestDist = Infinity;
            slides.forEach((slide, i) => {
                const center = slide.offsetLeft + slide.offsetWidth / 2;
                const dist = Math.abs(center - trackCenter);
                if (dist < bestDist) {
                    bestDist = dist;
                    bestIdx = i;
                }
            });
            return bestIdx;
        };

        const syncIndicators = (idx) => {
            if (idx === currentIdx && dots[idx]?.getAttribute('aria-current') === 'true') return;
            currentIdx = idx;
            dots.forEach((dot, i) => {
                dot.setAttribute('aria-current', i === idx ? 'true' : 'false');
            });
            if (counterEl) {
                counterEl.textContent = `Slide ${idx + 1} / ${slides.length}`;
            }
        };

        const goToIndex = (targetIdx, userInitiated = false) => {
            const wrapped = ((targetIdx % slides.length) + slides.length) % slides.length;
            const slide = slides[wrapped];
            if (!slide) return;
            pendingTarget = wrapped;
            syncIndicators(wrapped);
            track.scrollTo({
                left: slide.offsetLeft,
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
            });
            if (userInitiated) {
                resetAutoAdvance();
            }
        };

        const onScrollSettled = () => {
            const settled = nearestSlideIndex();
            pendingTarget = null;
            syncIndicators(settled);
            if (settled !== lastSettledIdx) {
                lastSettledIdx = settled;
                if (statusEl) {
                    statusEl.textContent = `Slide ${settled + 1} dari ${slides.length}`;
                }
            }
        };

        track.addEventListener('scroll', () => {
            if (pendingTarget === null) {
                if (scrollRaf) cancelAnimationFrame(scrollRaf);
                scrollRaf = requestAnimationFrame(() => syncIndicators(nearestSlideIndex()));
            }
            if (!('onscrollend' in window)) {
                clearTimeout(scrollDebounce);
                scrollDebounce = setTimeout(onScrollSettled, 130);
            }
        }, { passive: true });

        if ('onscrollend' in window) {
            track.addEventListener('scrollend', onScrollSettled);
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                const base = pendingTarget !== null ? pendingTarget : currentIdx;
                goToIndex(base - 1, true);
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                const base = pendingTarget !== null ? pendingTarget : currentIdx;
                goToIndex(base + 1, true);
            });
        }

        track.addEventListener('keydown', (e) => {
            if (e.target !== track) return;
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                goToIndex((pendingTarget !== null ? pendingTarget : currentIdx) + 1, true);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                goToIndex((pendingTarget !== null ? pendingTarget : currentIdx) - 1, true);
            }
        });

        const startAutoAdvance = () => {
            if (prefersReducedMotion() || autoTimer) return;
            autoTimer = setInterval(() => {
                if (document.hidden) return;
                goToIndex(currentIdx + 1, false);
            }, 6000);
        };

        const stopAutoAdvance = () => {
            if (autoTimer) {
                clearInterval(autoTimer);
                autoTimer = null;
            }
        };

        const resetAutoAdvance = () => {
            stopAutoAdvance();
            startAutoAdvance();
        };

        root.addEventListener('mouseenter', stopAutoAdvance);
        root.addEventListener('mouseleave', startAutoAdvance);
        root.addEventListener('focusin', stopAutoAdvance);
        root.addEventListener('focusout', (e) => {
            if (!root.contains(e.relatedTarget)) startAutoAdvance();
        });

        syncIndicators(0);
        startAutoAdvance();
    });
})();
