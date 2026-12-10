// Word-processor style editor for long texts in the admin (no HTML to type).
// Loaded on demand, only on pages that contain a rich-text field.
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';

const escapeHtml = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

// Older content may be plain text with blank lines between paragraphs.
export function toHtml(value) {
    const v = (value || '').trim();
    if (!v) return '';
    if (/<\/?[a-z][\s\S]*>/i.test(v)) return v;
    return v.split(/\n\s*\n/).map((p) => '<p>' + escapeHtml(p.trim()).replace(/\n/g, '<br>') + '</p>').join('');
}

export function createEditor({ element, input, placeholder, onChange }) {
    return new Editor({
        element,
        content: toHtml(input.value),
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3] }, code: false, codeBlock: false, strike: false, horizontalRule: false }),
            Link.configure({ openOnClick: false, autolink: true, defaultProtocol: 'https', HTMLAttributes: { rel: 'noopener', target: null } }),
            Placeholder.configure({ placeholder: placeholder || 'Start writing…' }),
        ],
        editorProps: {
            attributes: { class: 'a-prose min-h-[inherit] px-4 py-3 focus:outline-none', 'aria-multiline': 'true', role: 'textbox' },
        },
        onUpdate: ({ editor }) => {
            input.value = editor.isEmpty ? '' : editor.getHTML();
            input.dispatchEvent(new Event('input', { bubbles: true }));
            onChange?.();
        },
        onSelectionUpdate: () => onChange?.(),
        onTransaction: () => onChange?.(),
        onFocus: () => onChange?.(),
        onBlur: () => onChange?.(),
    });
}
