/* ATV Booking System: site-wide progressive-enhancement interactions.
   Vanilla JS, no dependencies, loaded with `defer` on public and admin pages.
   Every effect is optional: if this file fails, the page still works and all content stays visible
   (reveal styles only apply once html.io is set below). Motion is skipped under prefers-reduced-motion.
   Page-specific code lives next to it (booking-form.js). */
(() => {
    'use strict';
    const doc = document;
    const root = doc.documentElement;
    root.classList.add('js');

    const media = q => (window.matchMedia ? window.matchMedia(q) : { matches: false });
    const reduceMotion = media('(prefers-reduced-motion: reduce)');
    const finePointer = media('(hover: hover) and (pointer: fine)');
    const motionOK = () => !reduceMotion.matches;

    // Run fn at most once per animation frame, with the latest arguments.
    const perFrame = fn => {
        let args = null;
        return (...a) => {
            if (args === null) requestAnimationFrame(() => { const x = args; args = null; fn(...x); });
            args = a;
        };
    };

    /* Header glass + hide on scroll down, scroll progress bar, back-to-top button */
    const header = doc.querySelector('.site-header');
    const progress = doc.querySelector('.scroll-progress');
    const toTop = doc.querySelector('.to-top');
    if (header || progress || toTop) {
        let lastY = window.scrollY;
        const onScroll = perFrame(() => {
            const y = window.scrollY;
            const max = root.scrollHeight - window.innerHeight;
            if (progress) progress.style.setProperty('--p', max > 0 ? Math.min(1, y / max).toFixed(4) : 0);
            if (toTop) toTop.classList.toggle('is-visible', y > 700);
            if (header) {
                header.classList.toggle('is-scrolled', y > 8);
                const delta = y - lastY;
                if (y < 160 || delta < -6) {
                    header.classList.remove('is-hidden');
                } else if (delta > 6 && motionOK() && !header.contains(doc.activeElement)) {
                    header.classList.add('is-hidden');
                }
                if (Math.abs(delta) > 6 || y < 160) lastY = y;
            }
        });
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        onScroll();
        if (header) header.addEventListener('focusin', () => header.classList.remove('is-hidden'));
    }

    /* Scroll reveal (staggered inside [data-stagger]) and number counters */
    doc.querySelectorAll('[data-stagger]').forEach(group => {
        group.querySelectorAll('[data-reveal]').forEach((el, i) => el.style.setProperty('--i', Math.min(i, 6)));
    });

    const reveals = doc.querySelectorAll('[data-reveal]');
    const counters = doc.querySelectorAll('[data-count]');

    const countUp = el => {
        const target = parseInt(el.dataset.count, 10);
        if (!Number.isFinite(target) || !motionOK() || target === 0) return;
        const start = performance.now();
        const dur = 1100;
        const tick = now => {
            const k = Math.min(1, (now - start) / dur);
            el.textContent = String(Math.round(target * (1 - Math.pow(1 - k, 3))));
            if (k < 1) requestAnimationFrame(tick);
        };
        el.textContent = '0';
        requestAnimationFrame(tick);
    };

    if ('IntersectionObserver' in window) {
        if (reveals.length) {
            root.classList.add('io');
            const io = new IntersectionObserver(entries => entries.forEach(e => {
                if (!e.isIntersecting) return;
                e.target.classList.add('is-revealed');
                io.unobserve(e.target);
            }), { rootMargin: '0px 0px -6% 0px', threshold: 0.1 });
            reveals.forEach(el => io.observe(el));
            // Printing shows everything, even sections that were never scrolled into view.
            window.addEventListener('beforeprint', () => reveals.forEach(el => el.classList.add('is-revealed')));
        }
        if (counters.length) {
            const co = new IntersectionObserver(entries => entries.forEach(e => {
                if (!e.isIntersecting) return;
                countUp(e.target);
                co.unobserve(e.target);
            }), { threshold: 0.6 });
            counters.forEach(el => co.observe(el));
        }
    }

    /* Hero pointer parallax and ride-card tilt + spotlight (desktop pointer only) */
    if (finePointer.matches && motionOK()) {
        const hero = doc.querySelector('.hero');
        if (hero) {
            hero.addEventListener('pointermove', perFrame(e => {
                const r = hero.getBoundingClientRect();
                hero.style.setProperty('--mx', (((e.clientX - r.left) / r.width - 0.5) * 2).toFixed(3));
                hero.style.setProperty('--my', (((e.clientY - r.top) / r.height - 0.5) * 2).toFixed(3));
            }));
            hero.addEventListener('pointerleave', () => {
                hero.style.setProperty('--mx', 0);
                hero.style.setProperty('--my', 0);
            });
        }

        doc.querySelectorAll('[data-tilt]').forEach(card => {
            card.addEventListener('pointermove', perFrame(e => {
                const r = card.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width;
                const py = (e.clientY - r.top) / r.height;
                card.style.setProperty('--sx', (px * 100).toFixed(1) + '%');
                card.style.setProperty('--sy', (py * 100).toFixed(1) + '%');
                card.style.setProperty('--ry', ((px - 0.5) * 3).toFixed(2) + 'deg');
                card.style.setProperty('--rx', ((0.5 - py) * 3).toFixed(2) + 'deg');
            }));
            card.addEventListener('pointerleave', () => {
                card.style.setProperty('--rx', '0deg');
                card.style.setProperty('--ry', '0deg');
            });
        });
    }

    /* Marquee pause button: shown only when JS runs (CSS hides it under reduced motion).
       The label stays fixed; aria-pressed carries the paused state. */
    doc.querySelectorAll('.marquee').forEach(m => {
        const btn = m.querySelector('.marquee-toggle');
        if (!btn) return;
        btn.hidden = false;
        btn.addEventListener('click', () => {
            btn.setAttribute('aria-pressed', String(m.classList.toggle('is-paused')));
        });
    });

    /* [data-print] buttons print the page; hidden-until-JS via the `hidden` attribute */
    doc.querySelectorAll('[data-print]').forEach(btn => {
        btn.hidden = false;
        btn.addEventListener('click', () => window.print());
    });

    /* <form data-confirm="Question?"> asks before submitting (no JS: submits directly) */
    doc.addEventListener('submit', e => {
        const form = e.target.closest ? e.target.closest('form[data-confirm]') : null;
        if (form && !window.confirm(form.dataset.confirm)) e.preventDefault();
    });

    /* <dialog data-open-on-load>: modal shown once on page load (e.g. "Booking confirmed").
       Esc closes it natively; a click on the backdrop (outside the box) closes it too. */
    doc.querySelectorAll('dialog[data-open-on-load]').forEach(d => {
        if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', '');
        d.addEventListener('click', e => {
            if (e.target !== d) return;
            const r = d.getBoundingClientRect();
            const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
            if (!inside) d.close();
        });
    });
})();
