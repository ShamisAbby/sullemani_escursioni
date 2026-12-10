@props(['name', 'label' => null, 'value' => null, 'type' => 'text', 'help' => null, 'required' => false, 'errorKey' => null])
@php
    $key = $errorKey ?? str_replace(['[', ']'], ['.', ''], $name);
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="a-label">{{ $label }}@if ($required) <span class="text-rose-600">*</span>@endif</label>@endif
    <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($key, $value) }}" @if ($required) required @endif
        {{ $attributes->except('class')->merge(['class' => 'a-input']) }}>
    @if ($help)<p class="a-help">{{ $help }}</p>@endif
    @error($key)<p class="a-error">{{ $message }}</p>@enderror
</div>
