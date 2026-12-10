{{-- Coloured notice. $tone ('info' | 'warning' | 'success'), optional $title, $text (plain text) --}}
@php
    [$bg, $bar, $fg] = match ($tone ?? 'info') {
        'warning' => ['#fbf3ed', '#ae6433', '#7a4423'],
        'success' => ['#eaf7f0', '#2f9e6b', '#1d6b47'],
        default => ['#eef6f6', '#2d737a', '#1c4f55'],
    };
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:{{ $margin ?? '22px 0' }};">
    <tr><td style="background:{{ $bg }};border-left:4px solid {{ $bar }};border-radius:10px;padding:14px 18px;font-size:14px;line-height:22px;color:{{ $fg }};">
        @isset($title)<strong style="display:block;margin-bottom:2px;">{{ $title }}</strong>@endisset
        {!! nl2br(e($text)) !!}
    </td></tr>
</table>
