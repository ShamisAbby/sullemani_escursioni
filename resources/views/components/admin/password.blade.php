{{--
    Password field with a show/hide (eye) button. The value is never filled back in.
    Extra attributes (autocomplete, x-model, x-ref, placeholder…) go on the <input>.
--}}
@props(['name', 'label' => null, 'help' => null, 'required' => false, 'id' => null, 'errorKey' => null])
@php
    $key = $errorKey ?? $name;
    $id = $id ?? 'f_'.str_replace(['[', ']', '.'], '_', $name);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="a-label">{{ $label }}@if ($required) <span class="text-rose-600">*</span>@endif</label>@endif
    <div class="relative" x-data="{ visible: false }">
        <input id="{{ $id }}" type="password" :type="visible ? 'text' : 'password'" name="{{ $name }}" @if ($required) required @endif
            spellcheck="false" autocapitalize="off"
            {{ $attributes->except('class')->merge(['class' => 'a-input pr-11']) }}>
        <button type="button" @click="visible = !visible; $nextTick(() => $el.previousElementSibling.focus())"
                class="absolute inset-y-0 right-1.5 my-auto inline-flex size-8 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-canvas hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-lagoon-500"
                :aria-label="visible ? 'Hide password' : 'Show password'" :title="visible ? 'Hide password' : 'Show password'" :aria-pressed="visible.toString()" aria-controls="{{ $id }}" aria-label="Show password">
            <x-icon name="eye" class="size-[1.15rem]" x-show="!visible" />
            <x-icon name="eye-off" class="size-[1.15rem]" x-show="visible" x-cloak />
        </button>
    </div>
    @if ($help)<p class="a-help">{{ $help }}</p>@endif
    @error($key)<p class="a-error">{{ $message }}</p>@enderror
</div>
