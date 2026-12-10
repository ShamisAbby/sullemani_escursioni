@props(['user', 'size' => 'size-8'])
@if ($user?->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="" {{ $attributes->merge(['class' => "a-avatar $size object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "a-avatar $size"]) }}>{{ $user?->initials() ?? '?' }}</span>
@endif
