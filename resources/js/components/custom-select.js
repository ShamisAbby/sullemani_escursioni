/**
 * Custom dropdown for every <select> on the website and in the admin.
 *
 * The real <select> stays in the page (hidden) so forms, validation, Alpine x-model and
 * server-side code keep working unchanged. A styled button + list replaces only what you see.
 * Phones/tablets keep their native picker, which is the best experience there.
 *
 * Opt out on a single field with: <select data-native>
 */

const enhanced = new Set();
let openInstance = null;
let uid = 0;

const CHEVRON_CHECK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
const SEARCH_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/></svg>';

const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const norm = (s) => (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

function eligible(el) {
    return el instanceof HTMLSelectElement && !el.multiple && !(el.size > 1) && !el.hasAttribute('data-native') && !el.dataset.cs;
}

class CustomSelect {
    constructor(select) {
        this.select = select;
        this.id = 'cs-' + ++uid;
        this.lastValue = null;
        this.activeIndex = -1;
        this.query = '';
        this.typeahead = '';
        this.typeaheadTimer = null;

        select.dataset.cs = '1';
        enhanced.add(this);

        // Trigger button: takes the select's classes so it looks exactly like the closed field
        const btn = (this.button = document.createElement('button'));
        btn.type = 'button';
        btn.className = select.className + ' cs-trigger';
        btn.id = this.id + '-btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML = '<span class="cs-value"></span><svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        const label = select.id && document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
        if (label) {
            if (!label.id) label.id = this.id + '-label';
            btn.setAttribute('aria-labelledby', label.id + ' ' + btn.id);
        } else if (select.getAttribute('aria-label')) {
            btn.setAttribute('aria-label', select.getAttribute('aria-label'));
        }
        select.after(btn);

        // Hide the native select but keep it in the form (and reachable for validation messages)
        select.classList.add('cs-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.addEventListener('focus', () => btn.focus());
        select.addEventListener('change', () => this.sync());
        select.form?.addEventListener('reset', () => setTimeout(() => this.sync()));
        select.addEventListener('invalid', () => btn.classList.add('cs-invalid'));

        // Programmatic value changes (Alpine x-model, scripts) keep the button in sync
        const desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        const self = this;
        Object.defineProperty(select, 'value', {
            configurable: true,
            get() { return desc.get.call(this); },
            set(v) { desc.set.call(this, v); self.sync(); },
        });
        new MutationObserver(() => { this.sync(); if (this.panel) this.render(); }).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'label'] });

        btn.addEventListener('click', () => (this.panel ? this.close() : this.open()));
        btn.addEventListener('keydown', (e) => this.onButtonKey(e));

        this.sync();
    }

    options() {
        return Array.from(this.select.options);
    }

    sync() {
        const opt = this.select.options[this.select.selectedIndex];
        const text = opt ? opt.textContent.trim() : '';
        const span = this.button.querySelector('.cs-value');
        if (span.textContent !== text) span.textContent = text;
        // An empty first option ("All…", "Choose…") reads as a placeholder
        this.button.classList.toggle('cs-placeholder', !!opt && opt.value === '' && this.select.selectedIndex === 0);
        this.button.disabled = this.select.disabled;
        if (this.select.value !== this.lastValue) {
            this.lastValue = this.select.value;
            this.button.classList.remove('cs-invalid');
        }
    }

    choose(index) {
        const opt = this.select.options[index];
        if (!opt || opt.disabled) return;
        const changed = this.select.selectedIndex !== index;
        this.select.selectedIndex = index;
        this.sync();
        if (changed) {
            this.select.dispatchEvent(new Event('input', { bubbles: true }));
            this.select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        this.close();
        this.button.focus();
    }

    /* ---------- Panel ---------- */

    open() {
        if (this.select.disabled) return;
        openInstance?.close();
        openInstance = this;
        this.query = '';

        const panel = (this.panel = document.createElement('div'));
        panel.className = 'cs-panel';
        panel.id = this.id + '-panel';

        if (this.options().length > 8) {
            panel.innerHTML = `<div class="cs-search">${SEARCH_ICON}<input type="text" autocomplete="off" spellcheck="false" placeholder="${this.select.dataset.searchPlaceholder || (document.documentElement.lang === 'it' ? 'Cerca…' : 'Search…')}" aria-label="Search"></div>`;
            this.search = panel.querySelector('input');
            this.search.addEventListener('input', () => { this.query = this.search.value; this.render(); });
            this.search.addEventListener('keydown', (e) => this.onListKey(e));
        } else {
            this.search = null;
        }

        const list = (this.list = document.createElement('ul'));
        list.className = 'cs-list';
        list.setAttribute('role', 'listbox');
        list.id = this.id + '-list';
        list.tabIndex = -1;
        list.addEventListener('keydown', (e) => this.onListKey(e));
        list.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus where it is
        list.addEventListener('click', (e) => {
            const li = e.target.closest('[data-index]');
            if (li) this.choose(+li.dataset.index);
        });
        list.addEventListener('mousemove', (e) => {
            const li = e.target.closest('[data-index]');
            if (li && +li.dataset.index !== this.activeIndex) this.setActive(+li.dataset.index, false);
        });
        panel.appendChild(list);
        document.body.appendChild(panel);

        this.button.setAttribute('aria-expanded', 'true');
        this.button.setAttribute('aria-controls', list.id);
        this.button.classList.add('cs-open');

        this.render();
        this.activeIndex = this.select.selectedIndex;
        this.highlight(true);
        this.position();
        requestAnimationFrame(() => panel.classList.add('cs-in'));

        (this.search || list).focus({ preventScroll: true });

        this.onScroll = (e) => { if (!panel.contains(e.target)) this.position(); };
        this.onDocDown = (e) => { if (!panel.contains(e.target) && !this.button.contains(e.target)) this.close(); };
        window.addEventListener('scroll', this.onScroll, true);
        window.addEventListener('resize', this.onScroll);
        document.addEventListener('mousedown', this.onDocDown);
    }

    close() {
        if (!this.panel) return;
        const panel = this.panel;
        this.panel = this.list = this.search = null;
        if (openInstance === this) openInstance = null;
        this.button.setAttribute('aria-expanded', 'false');
        this.button.removeAttribute('aria-controls');
        this.button.removeAttribute('aria-activedescendant');
        this.button.classList.remove('cs-open');
        window.removeEventListener('scroll', this.onScroll, true);
        window.removeEventListener('resize', this.onScroll);
        document.removeEventListener('mousedown', this.onDocDown);
        panel.classList.remove('cs-in');
        panel.classList.add('cs-out');
        setTimeout(() => panel.remove(), 120);
    }

    render() {
        if (!this.list) return;
        const q = norm(this.query.trim());
        const selected = this.select.selectedIndex;
        let html = '';
        let lastGroup = null;
        let visible = 0;

        this.options().forEach((opt, i) => {
            if (opt.hidden) return;
            const text = opt.textContent.trim();
            if (q && !norm(text).includes(q)) return;
            const group = opt.parentElement.tagName === 'OPTGROUP' ? opt.parentElement : null;
            if (group && group !== lastGroup) {
                html += `<li class="cs-group" role="presentation">${escapeHtml(group.label)}</li>`;
            }
            lastGroup = group;
            visible++;
            const isSel = i === selected;
            html += `<li id="${this.id}-o${i}" role="option" data-index="${i}" class="cs-option${isSel ? ' cs-selected' : ''}${opt.disabled ? ' cs-disabled' : ''}${group ? ' cs-in-group' : ''}" aria-selected="${isSel}"${opt.disabled ? ' aria-disabled="true"' : ''}><span class="cs-text">${escapeHtml(text)}</span>${isSel ? '<span class="cs-check">' + CHEVRON_CHECK + '</span>' : ''}</li>`;
        });

        if (!visible) {
            html = `<li class="cs-empty" role="presentation">${document.documentElement.lang === 'it' ? 'Nessun risultato' : 'No results'}</li>`;
        }
        this.list.innerHTML = html;

        if (q) {
            const first = this.list.querySelector('.cs-option:not(.cs-disabled)');
            this.activeIndex = first ? +first.dataset.index : -1;
        }
        this.highlight(false);
    }

    position() {
        if (!this.panel) return;
        const r = this.button.getBoundingClientRect();
        if (r.bottom < 0 || r.top > window.innerHeight) return this.close();
        const p = this.panel;
        const gap = 6;
        const width = Math.max(r.width, 180);
        p.style.minWidth = width + 'px';
        p.style.maxWidth = Math.max(width, 360) + 'px';
        const spaceBelow = window.innerHeight - r.bottom - gap - 12;
        const spaceAbove = r.top - gap - 12;
        const wanted = Math.min(p.scrollHeight, 340);
        const above = spaceBelow < Math.min(wanted, 220) && spaceAbove > spaceBelow;
        const maxH = Math.max(140, Math.min(340, above ? spaceAbove : spaceBelow));
        p.style.maxHeight = maxH + 'px';
        p.classList.toggle('cs-above', above);
        let left = r.left;
        const pw = p.offsetWidth;
        if (left + pw > window.innerWidth - 8) left = Math.max(8, window.innerWidth - 8 - pw);
        p.style.left = left + 'px';
        p.style.top = above ? (r.top - gap - Math.min(p.offsetHeight, maxH)) + 'px' : (r.bottom + gap) + 'px';
    }

    /* ---------- Keyboard ---------- */

    navigable() {
        return this.list ? Array.from(this.list.querySelectorAll('.cs-option:not(.cs-disabled)')).map((li) => +li.dataset.index) : [];
    }

    setActive(index, scroll = true) {
        this.activeIndex = index;
        this.highlight(scroll);
    }

    highlight(scroll) {
        if (!this.list) return;
        this.list.querySelectorAll('.cs-active').forEach((el) => el.classList.remove('cs-active'));
        const li = this.list.querySelector(`[data-index="${this.activeIndex}"]`);
        if (li) {
            li.classList.add('cs-active');
            this.button.setAttribute('aria-activedescendant', li.id);
            this.list.setAttribute('aria-activedescendant', li.id);
            if (scroll) li.scrollIntoView({ block: 'nearest' });
        }
    }

    move(delta) {
        const nav = this.navigable();
        if (!nav.length) return;
        let pos = nav.indexOf(this.activeIndex);
        pos = pos === -1 ? (delta > 0 ? 0 : nav.length - 1) : Math.min(nav.length - 1, Math.max(0, pos + delta));
        this.setActive(nav[pos]);
    }

    onButtonKey(e) {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
            e.preventDefault();
            this.panel ? this.close() : this.open();
            return;
        }
        // Type a letter on the closed field to jump to a matching option (like a native select)
        if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
            clearTimeout(this.typeaheadTimer);
            this.typeahead += norm(e.key);
            this.typeaheadTimer = setTimeout(() => (this.typeahead = ''), 600);
            const i = this.options().findIndex((o) => !o.disabled && norm(o.textContent.trim()).startsWith(this.typeahead));
            if (i > -1 && i !== this.select.selectedIndex) {
                this.select.selectedIndex = i;
                this.sync();
                this.select.dispatchEvent(new Event('input', { bubbles: true }));
                this.select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
    }

    onListKey(e) {
        switch (e.key) {
            case 'ArrowDown': e.preventDefault(); this.move(1); break;
            case 'ArrowUp': e.preventDefault(); this.move(-1); break;
            case 'Home': if (!this.search) { e.preventDefault(); this.setActive(this.navigable()[0]); } break;
            case 'End': if (!this.search) { e.preventDefault(); this.setActive(this.navigable().at(-1)); } break;
            case 'PageDown': e.preventDefault(); this.move(8); break;
            case 'PageUp': e.preventDefault(); this.move(-8); break;
            case 'Enter': e.preventDefault(); if (this.activeIndex > -1) this.choose(this.activeIndex); break;
            case 'Escape': e.preventDefault(); e.stopPropagation(); this.close(); this.button.focus(); break;
            case 'Tab': this.close(); break;
            default:
                if (!this.search && e.key.length === 1) {
                    const i = this.navigable().find((idx) => norm(this.select.options[idx].textContent.trim()).startsWith(norm(e.key)));
                    if (i !== undefined) this.setActive(i);
                }
        }
    }
}

function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

export function enhanceSelects(root = document) {
    if (!finePointer()) return;
    const found = root instanceof HTMLSelectElement ? [root] : root.querySelectorAll?.('select') ?? [];
    found.forEach((el) => eligible(el) && new CustomSelect(el));
}

export function startCustomSelects() {
    if (!finePointer()) return;
    enhanceSelects(document);

    // Selects added later (Alpine templates, repeaters) are enhanced too
    new MutationObserver((records) => {
        for (const r of records) r.addedNodes.forEach((n) => n.nodeType === 1 && enhanceSelects(n));
        for (const inst of enhanced) {
            if (!inst.select.isConnected) {
                inst.close();
                inst.button.remove();
                enhanced.delete(inst);
            }
        }
    }).observe(document.body, { childList: true, subtree: true });

    // Safety net for value changes made without events (e.g. option.selected = true)
    setInterval(() => enhanced.forEach((inst) => inst.select.value !== inst.lastValue && inst.sync()), 300);
}
