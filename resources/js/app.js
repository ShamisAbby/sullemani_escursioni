import { startCustomSelects } from './components/custom-select';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';

import './components/gallery';
import './components/booking';
import './components/consent';

Alpine.plugin(collapse);
Alpine.plugin(focus);


// Desktop "Escursioni" mega menu: opens on hover (with a small delay so it doesn't flicker) or click.
Alpine.data('megaMenu', () => ({
    open: false,
    active: 0,
    timer: null,
    hoverCapable: window.matchMedia('(hover: hover)').matches,
    enter() {
        if (!this.hoverCapable) return;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.open = true), 90);
    },
    leave() {
        if (!this.hoverCapable) return;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.open = false), 220);
    },
    toggle() {
        clearTimeout(this.timer);
        this.open = !this.open;
    },
    close(focusTrigger = false) {
        clearTimeout(this.timer);
        if (this.open && focusTrigger) this.$refs.trigger.focus();
        this.open = false;
    },
    focusOut(e) {
        if (!this.$root.contains(e.relatedTarget)) this.open = false;
    },
}));


// «Richiedi un preventivo» opens in a popup on every page (the /richiedi-preventivo page still works without JS).
Alpine.data('quoteModal', (reopen = false) => ({
    open: false,
    init() {
        if (reopen) this.$nextTick(() => this.show());
    },
    show(detail = {}) {
        if (detail?.tour) {
            const select = this.$root.querySelector('select[name=tour_id]');
            if (select && [...select.options].some((o) => o.value === String(detail.tour))) select.value = String(detail.tour);
        }
        this.open = true;
        this.$nextTick(() => {
            const firstError = this.$root.querySelector('.field-error');
            (firstError?.previousElementSibling || this.$root.querySelector('input[name=name]'))?.focus({ preventScroll: true });
        });
    },
    close() {
        this.open = false;
    },
}));

document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target.closest('a[href]');
    if (!link || link.target === '_blank') return;
    let url;
    try { url = new URL(link.href, window.location.href); } catch { return; }
    if (url.origin !== window.location.origin || url.pathname.replace(/\/$/, '') !== '/richiedi-preventivo') return;
    if (!document.querySelector('[x-data^="quoteModal"]')) return; // already on the quote page
    e.preventDefault();
    window.dispatchEvent(new CustomEvent('open-quote', { detail: { tour: url.searchParams.get('tour') } }));
});

Alpine.store('mobileNav', { open: false });
// Close the phone menu if the screen becomes wide (rotation / resize)
window.matchMedia('(min-width: 1024px)').addEventListener?.('change', (e) => e.matches && (Alpine.store('mobileNav').open = false));

window.Alpine = Alpine;
Alpine.start();

// Styled dropdowns (after Alpine has set x-model values)
queueMicrotask(() => startCustomSelects());

/* ---------- Scroll reveals (played once) ---------- */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function setupReveals() {
    const items = document.querySelectorAll('[data-reveal]');
    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    // Stagger children of grids marked with data-reveal-group
    document.querySelectorAll('[data-reveal-group]').forEach((group) => {
        [...group.querySelectorAll(':scope > [data-reveal]')].forEach((el, i) => el.style.setProperty('--i', i % 6));
    });
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            // Also reveal anything the visitor jumped past (anchor links, fast scrolling)
            if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach((el) => io.observe(el));
}

/* ---------- Header: compact + shadow after scrolling ---------- */
function setupHeader() {
    const header = document.querySelector('.site-header');
    if (!header) return;
    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 24);
    update();
    window.addEventListener('scroll', update, { passive: true });
}


/* ---------- Phone tour carousels: one card at a time, auto-advance every 3 s ---------- */
function setupCarousels() {
    const phone = window.matchMedia('(max-width: 639px)');
    const DELAY = 3000;

    document.querySelectorAll('.m-carousel').forEach((track) => {
        const slides = () => [...track.children].filter((el) => el.offsetParent !== null && !el.classList.contains('more-card'));
        let timer = null;
        let paused = false;
        let inView = false;
        let dots = null;

        const pad = () => parseFloat(getComputedStyle(track).paddingLeft) || 0;
        // Slides are positioned relative to the track (position: relative on phones)
        const current = () => {
            const x = track.scrollLeft + pad();
            let best = 0;
            let dist = Infinity;
            slides().forEach((el, i) => {
                const d = Math.abs(el.offsetLeft - x);
                if (d < dist) { dist = d; best = i; }
            });
            return best;
        };
        const goTo = (i) => {
            const list = slides();
            if (!list.length) return;
            const el = list[(i + list.length) % list.length];
            track.scrollTo({ left: el.offsetLeft - pad(), behavior: reduceMotion ? 'auto' : 'smooth' });
        };
        const paintDots = () => {
            if (!dots) return;
            const i = current();
            [...dots.children].forEach((b, n) => b.setAttribute('aria-current', n === i ? 'true' : 'false'));
        };
        const stop = () => { clearInterval(timer); timer = null; };
        const start = () => {
            stop();
            if (!phone.matches || paused || !inView || reduceMotion || document.hidden || slides().length < 2) return;
            timer = setInterval(() => goTo(current() + 1), DELAY);
        };

        const build = () => {
            dots?.remove();
            dots = null;
            if (!phone.matches) { stop(); return; }
            // Cards outside the viewport horizontally would never trigger the scroll reveal
            [...track.children].forEach((el) => el.classList.add('is-visible'));
            const list = slides();
            if (list.length < 2) return;
            dots = document.createElement('div');
            dots.className = 'm-carousel-dots';
            list.forEach((el, n) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', `Vai alla scheda ${n + 1} di ${list.length}`);
                b.addEventListener('click', () => { goTo(n); start(); });
                dots.appendChild(b);
            });
            track.after(dots);
            paintDots();
            start();
        };

        // Pause while the visitor touches/drags the carousel, resume shortly after
        let resumeT = null;
        const hold = () => { paused = true; stop(); clearTimeout(resumeT); };
        const release = () => { clearTimeout(resumeT); resumeT = setTimeout(() => { paused = false; start(); }, DELAY); };
        track.addEventListener('pointerdown', hold, { passive: true });
        track.addEventListener('touchstart', hold, { passive: true });
        track.addEventListener('pointerup', release, { passive: true });
        track.addEventListener('touchend', release, { passive: true });
        track.addEventListener('pointercancel', release, { passive: true });
        track.addEventListener('focusin', hold);
        track.addEventListener('focusout', release);

        let raf = null;
        track.addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(paintDots); }, { passive: true });

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; inView ? start() : stop(); }, { threshold: 0.4 }).observe(track);
        } else {
            inView = true;
        }
        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
        phone.addEventListener('change', build);
        build();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setupReveals();
    setupHeader();
    setupCarousels();
});

// Prevent double submission of any form marked with data-once
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.hasAttribute('data-once')) return;
    if (form.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"]').forEach((btn) => {
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        if (btn.dataset.loadingText) {
            btn.innerHTML = `<span class="spinner" aria-hidden="true"></span><span>${btn.dataset.loadingText}</span>`;
        }
    });
});

// Coming back with the browser's Back button: re-enable forms that were being sent
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('form[data-submitting="1"]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[type="submit"]').forEach((btn) => {
            btn.disabled = false;
            if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
        });
    });
});
