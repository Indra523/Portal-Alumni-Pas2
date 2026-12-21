(() => {
    // 1. Accessible Spotlight Slider
    const carousels = document.querySelectorAll('[data-kiprah-carousel]');
    const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    carousels.forEach((root) => {
        const track = root.querySelector('.kiprah-track');
        const slides = track ? Array.from(track.querySelectorAll('.kiprah-slide')) : [];
        const prevBtn = root.querySelector('[data-direction="previous"]');
        const nextBtn = root.querySelector('[data-direction="next"]');
        const dotsNav = root.querySelector('.kiprah-dots');
        const counterEl = root.querySelector('[data-carousel-counter]');
        const statusEl = root.querySelector('[data-carousel-status]');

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
                btn.className = 'kiprah-dot';
                btn.setAttribute('aria-label', slide.dataset.markerName || `Sorotan ${idx + 1}`);
                btn.setAttribute('aria-current', idx === 0 ? 'true' : 'false');
                btn.addEventListener('click', () => goToIndex(idx, true));
                dotsNav.appendChild(btn);
                dots.push(btn);
            });
        }

        let currentIdx = 0;
        let scrollRaf = null;
        let scrollDebounce = null;
        let autoTimer = null;

        const nearestIndex = () => {
            const center = track.scrollLeft + track.clientWidth / 2;
            let bestIdx = 0;
            let bestDist = Infinity;
            slides.forEach((slide, i) => {
                const d = Math.abs(slide.offsetLeft + slide.offsetWidth / 2 - center);
                if (d < bestDist) {
                    bestDist = d;
                    bestIdx = i;
                }
            });
            return bestIdx;
        };

        const sync = (idx, announce = false) => {
            currentIdx = idx;
            dots.forEach((dot, i) => dot.setAttribute('aria-current', i === idx ? 'true' : 'false'));
            if (counterEl) counterEl.textContent = `Slide ${idx + 1} / ${slides.length}`;
            if (announce && statusEl) {
                const name = slides[idx]?.dataset.markerName || `Sorotan ${idx + 1}`;
                statusEl.textContent = `Menampilkan ${name} (${idx + 1} dari ${slides.length})`;
            }
        };

        const goToIndex = (target, userInitiated = false) => {
            const wrapped = ((target % slides.length) + slides.length) % slides.length;
            const slide = slides[wrapped];
            if (!slide) return;
            sync(wrapped, userInitiated);
            track.scrollTo({
                left: slide.offsetLeft,
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
            });
            if (userInitiated) resetAuto();
        };

        const stopAuto = () => {
            if (autoTimer) {
                clearInterval(autoTimer);
                autoTimer = null;
            }
        };

        const startAuto = () => {
            if (prefersReducedMotion() || slides.length < 2) return;
            stopAuto();
            autoTimer = setInterval(() => {
                if (!root.matches(':hover') && !root.matches(':focus-within') && !document.hidden) {
                    goToIndex(currentIdx + 1, false);
                }
            }, 6500);
        };

        const resetAuto = () => {
            stopAuto();
            startAuto();
        };

        prevBtn?.addEventListener('click', () => goToIndex(currentIdx - 1, true));
        nextBtn?.addEventListener('click', () => goToIndex(currentIdx + 1, true));

        track.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                goToIndex(currentIdx + 1, true);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                goToIndex(currentIdx - 1, true);
            }
        });

        track.addEventListener('scroll', () => {
            if (scrollRaf) cancelAnimationFrame(scrollRaf);
            scrollRaf = requestAnimationFrame(() => sync(nearestIndex(), false));
            clearTimeout(scrollDebounce);
            scrollDebounce = setTimeout(() => sync(nearestIndex(), false), 140);
        }, { passive: true });

        root.addEventListener('mouseenter', stopAuto);
        root.addEventListener('mouseleave', startAuto);
        root.addEventListener('focusin', stopAuto);
        root.addEventListener('focusout', startAuto);

        startAuto();
    });

    // 2. Copy link button (Async Clipboard + legacy fallback + accessible status live region)
    const copyTimers = new WeakMap();
    let lastAnnouncement = '';

    function legacyCopy(text) {
        const prevFocus = document.activeElement;
        const field = Object.assign(document.createElement('textarea'), { value: text });
        field.setAttribute('readonly', '');
        field.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0';
        document.body.append(field);
        field.focus({ preventScroll: true });
        field.select();
        field.setSelectionRange(0, field.value.length);
        try {
            return document.execCommand('copy');
        } finally {
            field.remove();
            prevFocus?.focus?.({ preventScroll: true });
        }
    }

    function reportCopy(btn, ok) {
        const tip = btn.nextElementSibling;
        if (!tip) return;
        clearTimeout(copyTimers.get(btn));
        btn.removeAttribute('data-copied');
        btn.removeAttribute('data-failed');
        let message = ok ? 'Tautan disalin' : 'Gagal menyalin';
        if (message === lastAnnouncement) message += '\u00A0';
        lastAnnouncement = message;
        tip.textContent = '';
        void btn.offsetWidth;
        btn.setAttribute(ok ? 'data-copied' : 'data-failed', '');
        requestAnimationFrame(() => { tip.textContent = message; });
        copyTimers.set(btn, setTimeout(() => {
            btn.removeAttribute('data-copied');
            btn.removeAttribute('data-failed');
            tip.textContent = '';
        }, 2200));
    }

    async function handleCopyUrl(btn) {
        const url = btn.dataset.copyUrl || window.location.href;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(url);
            } else if (!legacyCopy(url)) {
                throw new Error('Copy failed');
            }
            reportCopy(btn, true);
        } catch {
            try {
                if (legacyCopy(url)) {
                    reportCopy(btn, true);
                } else {
                    reportCopy(btn, false);
                }
            } catch {
                reportCopy(btn, false);
            }
        }
    }

    document.querySelectorAll('[data-copy-url]').forEach((btn) => {
        btn.addEventListener('click', () => handleCopyUrl(btn));
    });
})();
