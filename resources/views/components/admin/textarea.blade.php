@props(['name', 'label' => null, 'value' => null, 'rows' => 4, 'help' => null, 'required' => false])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="a-label">{{ $label }}@if ($required) <span class="text-rose-600">*</span>@endif</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($required) required @endif {{ $attributes->except('class')->merge(['class' => 'a-input']) }}>{{ old($key, $value) }}</textarea>
    @if ($help)<p class="a-help">{{ $help }}</p>@endif
    @error($key)<p class="a-error">{{ $message }}</p>@enderror
</div>
