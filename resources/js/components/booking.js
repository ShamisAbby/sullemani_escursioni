/**
 * Booking card on the tour page. Prices shown here are only a preview:
 * the server recalculates everything from the database.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('bookingCard', (config) => ({
        options: config.options || [],
        tour: config.tour,
        whatsappNumber: config.whatsapp,
        optionId: config.initialOption,
        date: config.old?.travel_date || '',
        adults: Number(config.old?.adults || 2),
        children: Number(config.old?.children || 0),
        sheetOpen: config.openSheet || false,
        // Wizard: current step of each form (desktop card and mobile sheet)
        steps: { desk: config.initialStep || 1, mob: config.initialStep || 1 },
        contact: {
            full_name: config.old?.full_name || '',
            email: config.old?.email || '',
            phone: config.old?.phone || '',
        },

        init() {
            // Briefly highlight the price/total when the traveller changes option or participants
            this.$watch('total', () => this.flash('[data-flash-total]'));
            this.$watch('optionId', () => this.flash('[data-flash-price]'));

            this.$root.querySelectorAll('form[data-booking-form]').forEach((form) => {
                const id = form.dataset.formId;
                form.addEventListener('submit', (e) => {
                    // Enter on steps 1–2 moves forward instead of sending
                    if (this.steps[id] < 3) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        this.next(id, form);
                        return;
                    }
                    const firstBad = this.validate(form);
                    if (firstBad) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        this.steps[id] = firstBad;
                        this.$nextTick(() => this.focusFirstError(form));
                    }
                });
                form.addEventListener('input', (e) => this.clearError(e.target));
                form.addEventListener('change', (e) => this.clearError(e.target));
            });

            // After the server sends the form back with errors, bring the first one into view
            this.$nextTick(() => setTimeout(() => {
                const form = [...this.$root.querySelectorAll('form[data-booking-form]')].find((f) => f.offsetParent !== null);
                if (form) this.focusFirstError(form);
            }, 350));
        },

        /* ---------- Wizard ---------- */
        next(id, form) {
            const step = this.steps[id];
            if (this.validate(form, step)) {
                this.$nextTick(() => this.focusFirstError(form));
                return;
            }
            this.steps[id] = Math.min(3, step + 1);
            this.afterStepChange(form);
        },
        back(id, form) {
            this.steps[id] = Math.max(1, this.steps[id] - 1);
            this.afterStepChange(form);
        },
        goTo(id, step, form) {
            if (step >= this.steps[id]) return; // only completed steps
            this.steps[id] = step;
            this.afterStepChange(form);
        },
        afterStepChange(form) {
            this.$nextTick(() => {
                const box = form.closest('[data-booking-scroll]');
                const top = form.querySelector('.bw-steps');
                if (box && box.scrollHeight > box.clientHeight) {
                    box.scrollTo({ top: Math.max(0, top.offsetTop - 12), behavior: 'smooth' });
                } else if (top.getBoundingClientRect().top < 80) {
                    top.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                const id = form.dataset.formId;
                const first = form.querySelector(`[data-step="${this.steps[id]}"] input:not([type=hidden]):not([type=radio]):not([type=checkbox]), [data-step="${this.steps[id]}"] select`);
                if (first && window.matchMedia('(hover: hover)').matches) setTimeout(() => first.focus({ preventScroll: true }), 220);
            });
        },
        get peopleText() {
            const a = Number(this.adults) || 0;
            const c = Number(this.children) || 0;
            return `${a} ${a === 1 ? 'adulto' : 'adulti'}${c ? `, ${c} ${c === 1 ? 'bambino' : 'bambini'}` : ''}`;
        },
        formatLongDate(value) {
            if (!value) return '';
            const d = new Date(value + 'T12:00:00');
            const s = d.toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            return s.charAt(0).toUpperCase() + s.slice(1);
        },

        /* ---------- Checks in the browser (the server checks everything again) ---------- */
        /** Checks one step (or all). Returns the first step with a problem, or 0 when everything is fine. */
        validate(form, onlyStep = null) {
            form.querySelectorAll('[data-client-error]').forEach((el) => el.remove());
            const field = (name) => form.querySelector(`[name="${name}"]`);
            const errors = [];
            const add = (step, el, msg, anchor = null) => {
                if (el && (onlyStep === null || onlyStep === step)) errors.push({ step, el, msg, anchor });
            };

            const option = field('tour_option_id');
            if (option && !option.value) add(1, option, "Scegli un'opzione.");

            const date = field('travel_date');
            if (!date.value) add(1, date, 'Scegli la data preferita.');
            else if (date.min && date.value < date.min) add(1, date, 'La data deve essere da domani in poi.');

            const adults = field('adults');
            if (!(Number(adults.value) >= 1)) add(1, adults, 'Indica almeno un adulto.', adults.closest('.grid'));

            const name = field('full_name');
            if (name.value.trim().length < 2) add(2, name, 'Inserisci nome e cognome.');

            const email = field('email');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())) add(2, email, email.value.trim() ? "Controlla l'indirizzo email." : 'Inserisci il tuo indirizzo email.');

            const phone = field('phone');
            if (phone.value.replace(/\D/g, '').length < 6) add(2, phone, phone.value.trim() ? 'Controlla il numero di telefono (con prefisso, es. +39).' : 'Inserisci un numero di telefono o WhatsApp.');

            const privacy = field('privacy');
            if (!privacy.checked) add(3, privacy, "Per inviare la richiesta accetta l'informativa sulla privacy.", privacy.closest('label'));

            for (const { el, msg, anchor } of errors) {
                const p = document.createElement('p');
                p.className = 'field-error';
                p.dataset.clientError = el.name;
                p.textContent = msg;
                (anchor || el.closest('.flex.items-center.rounded-md') || el).after(p);
                el.setAttribute('aria-invalid', 'true');
            }

            return errors.length ? Math.min(...errors.map((e) => e.step)) : 0;
        },
        focusFirstError(form) {
            const err = [...form.querySelectorAll('.field-error')].find((p) => p.offsetParent !== null);
            if (!err) return;
            const el = err.parentElement.querySelector('input:not([type=hidden]), select, textarea') || err;
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => el.focus({ preventScroll: true }), 250);
        },
        clearError(el) {
            if (!el?.name) return;
            el.removeAttribute('aria-invalid');
            el.closest('form')?.querySelectorAll(`[data-client-error="${el.name}"]`).forEach((p) => p.remove());
        },
        flash(selector) {
            this.$root.querySelectorAll(selector).forEach((el) => {
                el.classList.remove('value-flash');
                void el.offsetWidth; // restart the animation
                el.classList.add('value-flash');
            });
        },

        get option() {
            return this.options.find((o) => String(o.id) === String(this.optionId)) || null;
        },
        /* Group-size prices (e.g. safaris): total for the whole group, one row per number of people */
        get groups() {
            return (this.option ? this.option.groups : this.tour.groups) || [];
        },
        get people() {
            return (Number(this.adults) || 0) + (Number(this.children) || 0);
        },
        get groupRow() {
            return this.groups.find((r) => r.people === this.people) || null;
        },
        /** "da" prefix: the price shown is the lowest one, not the one for this group */
        get fromPrice() {
            return this.groups.length > 0 && !this.groupRow;
        },
        get price() {
            if (this.groups.length) return this.groupRow ? this.groupRow.per_person : Math.min(...this.groups.map((r) => r.per_person));
            return this.option ? this.option.price : this.tour.price;
        },
        get childPrice() {
            return this.option ? this.option.child_price : this.tour.child_price;
        },
        get basis() {
            return (this.option ? this.option.basis : this.tour.basis) || 'per_person';
        },
        get basisLabel() {
            if (this.groups.length) return this.groupRow ? `a persona (${this.people} persone)` : 'a persona';
            return this.option ? this.option.basis_label : this.tour.basis_label;
        },
        get totalNote() {
            if (this.groups.length) return `Per ${this.people} ${this.people === 1 ? 'persona' : 'persone'} il prezzo è su richiesta: ti mandiamo un preventivo.`;
            return 'Il prezzo per i bambini ti verrà comunicato con la conferma.';
        },
        get total() {
            if (this.groups.length) return this.groupRow ? this.groupRow.total : null;
            if (this.price === null || this.price === undefined) return null;
            if (this.basis !== 'per_person') return this.price;
            if (this.children > 0 && (this.childPrice === null || this.childPrice === undefined)) return null;
            return this.price * this.adults + (this.childPrice || 0) * this.children;
        },
        money(value) {
            if (value === null || value === undefined) return '';
            const n = new Intl.NumberFormat('it-IT', { minimumFractionDigits: value % 1 ? 2 : 0, maximumFractionDigits: 2, useGrouping: 'always' }).format(value);
            return this.tour.currency === 'EUR' ? `€ ${n}` : this.tour.currency === 'USD' ? `US$ ${n}` : `${n} ${this.tour.currency}`;
        },
        formatDate(value) {
            if (!value) return '';
            const [y, m, d] = value.split('-');
            return `${d}/${m}/${y}`;
        },
        get whatsappUrl() {
            if (!this.whatsappNumber) return null;
            const lines = [
                `Ciao! Vorrei informazioni sull'escursione "${this.tour.title}".`,
                this.option ? `Opzione: ${this.option.name}` : null,
                this.date ? `Data preferita: ${this.formatDate(this.date)}` : null,
                `Partecipanti: ${this.adults} ${this.adults === 1 ? 'adulto' : 'adulti'}${this.children ? `, ${this.children} ${this.children === 1 ? 'bambino' : 'bambini'}` : ''}`,
                'Potete indicarmi disponibilità e prezzo? Grazie!',
            ].filter(Boolean);
            return `https://wa.me/${this.whatsappNumber}?text=${encodeURIComponent(lines.join('\n'))}`;
        },
        inc(field, max = 60) { this[field] = Math.min(max, Number(this[field]) + 1); },
        dec(field, min = 0) { this[field] = Math.max(min, Number(this[field]) - 1); },
    }));
});
