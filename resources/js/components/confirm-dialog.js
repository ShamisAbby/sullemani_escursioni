/**
 * Styled replacement for window.confirm() used by every <form data-confirm="…"> in the admin.
 *
 *   data-confirm="Delete this page? Linked menu items stay."   → title = first question, text = the rest
 *   data-confirm-title / data-confirm-ok / data-confirm-cancel / data-confirm-tone (danger | warning | success | primary)
 *
 * Returns a Promise<boolean>. Accessible: focus trap, Esc to cancel, focus returns to the button.
 */
const ICONS = {
    danger: '<path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 1.8h7a2 2 0 0 0 2-1.8l1-12M9 7V4.8A.8.8 0 0 1 9.8 4h4.4a.8.8 0 0 1 .8.8V7"/>',
    warning: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 2.4 17.6A2 2 0 0 0 4.1 20.6h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
    success: '<path d="M4 12.5 9 17.5 20 6.5"/>',
    send: '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/>',
    primary: '<circle cx="12" cy="12" r="9"/><path d="M12 8v4.5M12 16h.01"/>',
};

function guess(message) {
    const m = message.trim();
    const verb = (m.match(/^(\w+)/) || [, ''])[1].toLowerCase();
    if (/^(delete|remove|permanently)/i.test(m)) return { tone: 'danger', ok: verb === 'remove' ? 'Remove' : 'Delete', icon: 'danger' };
    if (/^send|resend/i.test(m)) return { tone: 'primary', ok: 'Send', icon: 'send' };
    if (/^confirm/i.test(m)) return { tone: 'success', ok: 'Confirm', icon: 'success' };
    if (/^turn .* on|^turn .* off/i.test(m) || /maintenance/i.test(m)) return { tone: 'warning', ok: 'Yes, continue', icon: 'warning' };
    return { tone: 'primary', ok: 'Continue', icon: 'primary' };
}

function split(message) {
    const i = message.indexOf('?');
    if (i > 0 && i < message.length - 1) return [message.slice(0, i + 1).trim(), message.slice(i + 1).trim()];
    return [message.trim(), ''];
}

let open = null;

export function confirmDialog({ title, text = '', ok = 'OK', cancel = 'Cancel', tone = 'primary', icon = null }) {
    if (open) open.close(false);

    return new Promise((resolve) => {
        const previous = document.activeElement;
        const root = document.createElement('div');
        root.className = `a-confirm a-confirm--${tone}`;
        root.innerHTML = `
            <div class="a-confirm__backdrop" data-cancel></div>
            <div class="a-confirm__panel" role="alertdialog" aria-modal="true" aria-labelledby="a-confirm-title" ${text ? 'aria-describedby="a-confirm-text"' : ''}>
                <div class="a-confirm__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${ICONS[icon || tone] || ICONS.primary}</svg></div>
                <div class="a-confirm__body">
                    <h2 id="a-confirm-title" class="a-confirm__title"></h2>
                    ${text ? '<p id="a-confirm-text" class="a-confirm__text"></p>' : ''}
                </div>
                <div class="a-confirm__actions">
                    <button type="button" class="a-btn a-btn-secondary" data-cancel></button>
                    <button type="button" class="a-btn a-confirm__ok" data-ok></button>
                </div>
            </div>`;
        root.querySelector('.a-confirm__title').textContent = title;
        if (text) root.querySelector('.a-confirm__text').textContent = text;
        root.querySelector('button[data-cancel]').textContent = cancel;
        root.querySelector('[data-ok]').textContent = ok;

        const okBtn = root.querySelector('[data-ok]');
        const cancelBtn = root.querySelector('button[data-cancel]');

        const close = (result) => {
            document.removeEventListener('keydown', onKey, true);
            root.classList.remove('is-open');
            document.documentElement.classList.remove('a-confirm-lock');
            setTimeout(() => root.remove(), 180);
            open = null;
            if (previous && typeof previous.focus === 'function') previous.focus({ preventScroll: true });
            resolve(result);
        };
        const onKey = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); close(false); }
            if (e.key === 'Tab') { // keep focus inside the dialog
                e.preventDefault();
                (document.activeElement === okBtn ? cancelBtn : okBtn).focus();
            }
            if (e.key === 'Enter' && document.activeElement !== cancelBtn && document.activeElement !== okBtn) {
                e.preventDefault(); close(true);
            }
        };

        root.addEventListener('click', (e) => {
            if (e.target.closest('[data-ok]')) close(true);
            else if (e.target.closest('[data-cancel]')) close(false);
        });
        document.addEventListener('keydown', onKey, true);

        document.body.appendChild(root);
        document.documentElement.classList.add('a-confirm-lock');
        requestAnimationFrame(() => root.classList.add('is-open'));
        // Safer default for destructive actions: focus "Cancel"
        (tone === 'danger' ? cancelBtn : okBtn).focus({ preventScroll: true });

        open = { close };
    });
}

/** Ask before submitting any form marked with data-confirm. */
export function startConfirmForms() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
        if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }

        event.preventDefault();
        event.stopImmediatePropagation();

        const message = form.getAttribute('data-confirm');
        const [title, text] = split(message);
        const g = guess(message);
        const ok = await confirmDialog({
            title: form.dataset.confirmTitle || title,
            text: form.dataset.confirmText ?? text,
            ok: form.dataset.confirmOk || g.ok,
            cancel: form.dataset.confirmCancel || 'Cancel',
            tone: form.dataset.confirmTone || g.tone,
            icon: form.dataset.confirmTone ? null : g.icon,
        });
        if (!ok) return;

        form.dataset.confirmed = '1';
        const submitter = event.submitter && event.submitter.form === form ? event.submitter : undefined;
        if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter);
        else form.submit();
    }, true); // capture: runs before the loading-spinner handler

    // Links can ask too: <a href="…" data-confirm="…">
    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-confirm]');
        if (!link || event.defaultPrevented) return;
        event.preventDefault();
        const [title, text] = split(link.getAttribute('data-confirm'));
        const g = guess(link.getAttribute('data-confirm'));
        if (await confirmDialog({ title, text, ok: link.dataset.confirmOk || g.ok, tone: link.dataset.confirmTone || g.tone, icon: g.icon })) {
            window.location.href = link.href;
        }
    });
}
