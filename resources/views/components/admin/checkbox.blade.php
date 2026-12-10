@props(['name', 'label', 'checked' => false, 'help' => null])
@php $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="inline-flex items-start gap-2.5 text-sm text-slate-700">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($key, $checked)) class="mt-0.5 size-4 rounded border-slate-300 accent-lagoon-600">
        <span><span class="font-medium">{{ $label }}</span>@if ($help)<span class="block text-xs text-slate-500">{{ $help }}</span>@endif</span>
    </label>
</div>
