import { prepareImage, uploadWithProgress, errorMessage } from './components/image-prep';
import { startCustomSelects } from './components/custom-select';
import { startConfirmForms, confirmDialog } from './components/confirm-dialog';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';

Alpine.plugin(collapse);
Alpine.plugin(focus);

/** Generic repeatable rows (options, itinerary, inclusions, FAQs...). */
Alpine.data('repeater', (initial = [], blank = {}) => ({
    rows: initial.map((r) => ({ _key: Math.random().toString(36).slice(2), ...r })),
    add() { this.rows.push({ _key: Math.random().toString(36).slice(2), ...JSON.parse(JSON.stringify(blank)) }); },
    remove(i) { this.rows.splice(i, 1); },
    up(i) { if (i > 0) this.rows.splice(i - 1, 0, this.rows.splice(i, 1)[0]); },
    down(i) { if (i < this.rows.length - 1) this.rows.splice(i + 1, 0, this.rows.splice(i, 1)[0]); },
}));

/** Image picker backed by the media library (single or multiple). */
Alpine.data('mediaPicker', (config) => ({
    multiple: config.multiple || false,
    selected: config.selected || [], // [{id, url, alt}]
    open: false,
    items: [],
    next: null,
    q: '',
    loading: false,
    uploading: false,
    error: null,
    async load(reset = true) {
        this.loading = true;
        const url = reset ? `${config.endpoint}?q=${encodeURIComponent(this.q)}` : this.next;
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const json = await res.json();
        this.items = reset ? json.data : [...this.items, ...json.data];
        this.next = json.next;
        this.loading = false;
    },
    show() { this.open = true; this.load(); },
    pick(item) {
        if (this.multiple) {
            if (!this.selected.find((s) => s.id === item.id)) this.selected.push({ ...item, alt: item.alt || '' });
        } else {
            this.selected = [item];
            this.open = false;
        }
    },
    isPicked(item) { return this.selected.some((s) => s.id === item.id); },
    remove(i) { this.selected.splice(i, 1); },
    up(i) { if (i > 0) this.selected.splice(i - 1, 0, this.selected.splice(i, 1)[0]); },
    async upload(event) {
        const files = [...event.target.files];
        this.uploading = true;
        this.error = null;
        for (const original of files) {
            const file = await prepareImage(original);
            const body = new FormData();
            body.append('file', file);
            body.append('_token', document.querySelector('meta[name=csrf-token]').content);
            const res = await uploadWithProgress(config.uploadEndpoint, body);
            if (res.ok) {
                this.pick(res.json);
            } else {
                this.error = `${original.name}: ${errorMessage(res)}`;
            }
        }
        this.uploading = false;
        event.target.value = '';
        if (this.open) this.load();
    },
}));

// Media library uploader: drag & drop, shrinks photos in the browser, uploads them one by one with progress.
Alpine.data('mediaUploader', (config) => {
    const raw = new Map(); // File objects kept outside Alpine's reactive proxy
    return {
    files: [],
    dragging: false,
    busy: false,
    alt: '',
    credit: '',
    get doneCount() { return this.files.filter((f) => f.status === 'done').length; },
    get errorCount() { return this.files.filter((f) => f.status === 'error').length; },
    add(list) {
        for (const file of list) {
            if (!file.type.startsWith('image/')) continue;
            const id = Math.random().toString(36).slice(2);
            raw.set(id, file);
            this.files.push({ id, name: file.name, size: file.size, thumb: URL.createObjectURL(file), status: 'waiting', progress: 0, message: '' });
        }
        if (config.autostart !== false) this.start();
    },
    drop(e) {
        this.dragging = false;
        this.add(e.dataTransfer.files);
    },
    pick(e) {
        this.add(e.target.files);
        e.target.value = '';
    },
    remove(item) {
        URL.revokeObjectURL(item.thumb);
        raw.delete(item.id);
        this.files = this.files.filter((f) => f.id !== item.id);
    },
    async start() {
        if (this.busy) return;
        this.busy = true;
        let item;
        while ((item = this.files.find((f) => f.status === 'waiting'))) {
            item.status = 'preparing';
            const file = await prepareImage(raw.get(item.id));
            item.finalSize = file.size;
            item.status = 'uploading';
            const body = new FormData();
            body.append('file', file);
            body.append('_token', config.csrf);
            if (this.alt) body.append('alt', this.alt);
            if (this.credit) body.append('credit', this.credit);
            const res = await uploadWithProgress(config.endpoint, body, (p) => (item.progress = p));
            if (res.ok) {
                item.status = 'done';
                item.progress = 100;
            } else {
                item.status = 'error';
                item.message = errorMessage(res);
            }
        }
        this.busy = false;
        if (this.doneCount && !this.errorCount) {
            setTimeout(() => window.location.reload(), 900);
        }
    },
    kb(bytes) { return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB'; },
    };
});

/** Number that counts up from 0 (dashboard tiles). */
// Rich text field: toolbar formatting instead of HTML tags. Tiptap is loaded only when needed.
Alpine.data('richText', (placeholder = '') => {
    let editor = null; // kept outside Alpine's reactive proxy on purpose

    return {
        ready: false,
        focused: false,
        active: {},
        linkOpen: false,
        linkUrl: '',

        async init() {
            const { createEditor } = await import('./components/rich-text.js');
            editor = createEditor({ element: this.$refs.editor, input: this.$refs.input, placeholder, onChange: () => this.refresh() });
            this.ready = true;
            this.refresh();
        },

        destroy() {
            editor?.destroy();
            editor = null;
        },

        refresh() {
            if (!editor) return;
            this.focused = editor.isFocused;
            this.active = {
                bold: editor.isActive('bold'),
                italic: editor.isActive('italic'),
                h2: editor.isActive('heading', { level: 2 }),
                h3: editor.isActive('heading', { level: 3 }),
                bullet: editor.isActive('bulletList'),
                ordered: editor.isActive('orderedList'),
                quote: editor.isActive('blockquote'),
                link: editor.isActive('link'),
                undo: editor.can().undo(),
                redo: editor.can().redo(),
            };
        },

        run(action) {
            if (!editor) return;
            const c = editor.chain().focus();
            ({
                bold: () => c.toggleBold(),
                italic: () => c.toggleItalic(),
                h2: () => c.toggleHeading({ level: 2 }),
                h3: () => c.toggleHeading({ level: 3 }),
                bullet: () => c.toggleBulletList(),
                ordered: () => c.toggleOrderedList(),
                quote: () => c.toggleBlockquote(),
                unlink: () => c.extendMarkRange('link').unsetLink(),
                undo: () => c.undo(),
                redo: () => c.redo(),
                clear: () => c.unsetAllMarks().clearNodes(),
            })[action]().run();
        },

        openLink() {
            if (!editor) return;
            this.linkUrl = editor.getAttributes('link').href || '';
            this.linkOpen = true;
            this.$nextTick(() => this.$refs.linkInput?.focus());
        },

        applyLink() {
            let url = this.linkUrl.trim();
            const c = editor.chain().focus().extendMarkRange('link');
            if (!url) {
                c.unsetLink().run();
            } else {
                if (!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) url = 'https://' + url;
                if (editor.state.selection.empty && !editor.isActive('link')) {
                    c.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] }).run();
                } else {
                    c.setLink({ href: url }).run();
                }
            }
            this.linkOpen = false;
        },
    };
});

Alpine.data('visitorMap', (points = []) => ({
    map: null,
    ready: false,
    zoom: 1,
    async init() {
        const { drawWorldMap } = await import('./components/world-map.js');
        this.map = drawWorldMap(this.$refs.canvas, points);
        this.ready = true;
    },
    zoomIn() { this.map?.zoomIn(); this.zoom = this.map?.scale() ?? 1; },
    zoomOut() { this.map?.zoomOut(); this.zoom = this.map?.scale() ?? 1; },
}));

Alpine.data('countUp', (target) => ({
    value: 0,
    init() {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce || target <= 0) { this.value = target; return; }
        const duration = Math.min(900, 300 + target * 40);
        const start = performance.now();
        const tick = (now) => {
            const p = Math.min(1, (now - start) / duration);
            this.value = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    },
}));

/** Flash message that closes itself (success/info) and can be dismissed. */
Alpine.data('flash', (autoClose = true) => ({
    show: true,
    init() { if (autoClose) setTimeout(() => (this.show = false), 6000); },
}));

window.Alpine = Alpine;
// Shrinks the photo chosen in a normal <input type=file> before its form is submitted
window.shrinkFileInput = async (input) => {
    const file = input.files?.[0];
    if (!file) return;
    try {
        const smaller = await prepareImage(file);
        if (smaller !== file && typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(smaller);
            input.files = dt.files;
        }
    } catch {}
};

// Phones: every .a-table becomes a list of cards. Each cell gets its column name as a label.
function stackTables(root = document) {
    root.querySelectorAll('table.a-table:not(.is-stacked):not(.no-stack)').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        if (!heads.length) return;
        table.querySelectorAll('tbody tr').forEach((tr) => {
            let col = 0;
            [...tr.children].forEach((td, i) => {
                const hasActions = td.querySelector('.a-btn, form, button');
                if (!td.hasAttribute('data-label')) td.setAttribute('data-label', hasActions ? '' : (heads[col] ?? ''));
                // Keep multi-line cell content together on the right-hand side
                if (i > 0 && !hasActions && td.childNodes.length > 1 && !td.querySelector(':scope > .a-cell')) {
                    const wrap = document.createElement('div');
                    wrap.className = 'a-cell';
                    while (td.firstChild) wrap.appendChild(td.firstChild);
                    td.appendChild(wrap);
                }
                col += td.colSpan || 1;
            });
        });
        table.classList.add('is-stacked');
        const wrap = table.closest('.overflow-x-auto');
        if (wrap) wrap.classList.add('a-table-wrap');
    });
}
document.addEventListener('DOMContentLoaded', () => stackTables());

Alpine.start();

// Styled dropdowns (after Alpine has set x-model values)
queueMicrotask(() => startCustomSelects());

// Styled confirmation dialogs for <form data-confirm="…"> (replaces the browser's confirm box)
startConfirmForms();
window.confirmDialog = confirmDialog;

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented) return;

    // Loading state on the button that submitted the form (GET filters excluded)
    const button = event.submitter;
    if (!button || form.method.toLowerCase() === 'get' || button.dataset.noSpinner !== undefined) return;
    setTimeout(() => {
        button.disabled = true;
        button.classList.add('opacity-80');
        button.innerHTML = `<span class="a-spinner" aria-hidden="true"></span><span>${button.textContent.trim()}</span>`;
    }, 0);
});

// Safari/Firefox back button: restore buttons if the page comes back from cache
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('button[disabled].opacity-80').forEach((b) => {
        b.disabled = false;
        b.classList.remove('opacity-80');
        b.querySelector('.a-spinner')?.remove();
    });
});
