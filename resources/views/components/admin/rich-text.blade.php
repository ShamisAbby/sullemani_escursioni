@props(['name', 'label' => null, 'value' => null, 'help' => null, 'required' => false, 'placeholder' => 'Start writing…', 'minHeight' => '14rem'])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $tools = [
        ['bold', 'Bold (Ctrl/⌘+B)', '<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7zm0 7h7a3.5 3.5 0 0 1 0 7H7z"/>'],
        ['italic', 'Italic (Ctrl/⌘+I)', '<path d="M10 5h8M6 19h8M14.5 5 9.5 19"/>'],
        '|',
        ['h2', 'Heading', null, 'H2'],
        ['h3', 'Subheading', null, 'H3'],
        '|',
        ['bullet', 'Bulleted list', '<path d="M9.5 6.5H20M9.5 12H20M9.5 17.5H20"/><circle cx="5" cy="6.5" r="1.1" fill="currentColor"/><circle cx="5" cy="12" r="1.1" fill="currentColor"/><circle cx="5" cy="17.5" r="1.1" fill="currentColor"/>'],
        ['ordered', 'Numbered list', '<path d="M10 6.5h10M10 12h10M10 17.5h10M4.5 5l1.2-.7V9M4.2 13.6c.4-.6 2.3-.8 2.1.6-.1.7-2.2 1.6-2.2 2.3h2.4"/>'],
        ['quote', 'Quote', '<path d="M5 17c0-4 1.5-7 4.5-9M13 17c0-4 1.5-7 4.5-9"/><path d="M5 17h3.5v-3.5H5zM13 17h3.5v-3.5H13z"/>'],
        ['link', 'Link', '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>'],
        '|',
        ['clear', 'Remove formatting', '<path d="M6 5h12M12 5l-3 14M4 20 20 4"/>'],
        ['undo', 'Undo (Ctrl/⌘+Z)', '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>'],
        ['redo', 'Redo', '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>'],
    ];
@endphp
<div {{ $attributes->only('class') }} x-data="richText(@js($placeholder))">
    @if ($label)<label for="{{ $id }}" class="a-label" @click.prevent="$refs.editor.querySelector('[contenteditable]')?.focus()">{{ $label }}@if ($required) <span class="text-rose-600">*</span>@endif</label>@endif

    <div class="a-rte overflow-hidden rounded-lg border bg-white transition-[border-color,box-shadow] duration-150 @error($key) border-rose-400 @else border-line-strong @enderror"
         :class="focused && 'border-lagoon-500 ring-4 ring-lagoon-500/15'">
        <div class="flex flex-wrap items-center gap-0.5 border-b border-line bg-canvas/70 px-1.5 py-1" role="toolbar" aria-label="Text formatting">
            @foreach ($tools as $t)
                @if ($t === '|')
                    <span class="mx-1 h-5 w-px bg-line-strong" aria-hidden="true"></span>
                @else
                    @php [$action, $title, $svg] = $t; $text = $t[3] ?? null; @endphp
                    <button type="button" title="{{ $title }}" aria-label="{{ $title }}"
                            @mousedown.prevent
                            @click="{{ $action === 'link' ? 'openLink()' : "run('$action')" }}"
                            :aria-pressed="!!active.{{ $action }}"
                            @if (in_array($action, ['undo', 'redo'])) :disabled="!active.{{ $action }}" @endif
                            :class="active.{{ $action }} && !['undo','redo'].includes('{{ $action }}') ? 'bg-lagoon-100 text-lagoon-800' : 'text-slate-600 hover:bg-white hover:text-slate-900'"
                            class="inline-flex h-8 min-w-8 items-center justify-center rounded-md px-1.5 text-sm transition-colors disabled:cursor-default disabled:opacity-35 disabled:hover:bg-transparent">
                        @if ($text)
                            <span class="text-[0.8rem] font-bold">{{ $text }}</span>
                        @else
                            <svg viewBox="0 0 24 24" class="size-[1.05rem]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $svg !!}</svg>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>

        {{-- Link bar --}}
        <div x-show="linkOpen" x-cloak x-transition.opacity.duration.150ms class="flex flex-wrap items-center gap-2 border-b border-line bg-lagoon-50/60 px-3 py-2">
            <label class="text-xs font-medium text-slate-600" :for="'{{ $id }}_link'">Link address</label>
            <input :id="'{{ $id }}_link'" x-ref="linkInput" type="url" x-model="linkUrl" placeholder="https://… or /escursioni/…"
                   @keydown.enter.prevent="applyLink()" @keydown.escape.prevent="linkOpen = false"
                   class="a-input min-w-0 flex-1 py-1.5 text-[0.8125rem]">
            <button type="button" class="a-btn a-btn-primary a-btn-sm" @click="applyLink()">Apply</button>
            <button type="button" x-show="active.link" class="a-btn a-btn-ghost a-btn-sm text-rose-600" @click="run('unlink'); linkOpen = false">Remove link</button>
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="linkOpen = false">Cancel</button>
        </div>

        <div x-ref="editor" class="max-h-[34rem] overflow-y-auto" style="min-height: {{ $minHeight }}">
            {{-- Shown only until the editor has loaded --}}
            <div x-show="!ready" class="px-4 py-3 text-sm text-muted">Loading editor…</div>
        </div>
    </div>

    <textarea x-ref="input" id="{{ $id }}" name="{{ $name }}" class="hidden">{{ old($key, $value) }}</textarea>
    <p class="a-help">{{ $help ?? 'Use the toolbar to format the text: no code needed. Press Enter for a new paragraph.' }}</p>
    @error($key)<p class="a-error">{{ $message }}</p>@enderror
</div>
