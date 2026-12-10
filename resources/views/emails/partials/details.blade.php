{{-- Rounded key/value card. $rows (label => value, empty values skipped), optional $title, $highlight (label to emphasise) --}}
@php $rows = array_filter($rows, fn ($v) => $v !== null && $v !== ''); @endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:{{ $margin ?? '22px 0' }};border:1px solid #dce8e6;border-radius:14px;border-collapse:separate;background:#f9fbfb;">
    @isset($title)
        <tr><td colspan="2" style="padding:14px 20px 4px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#468f95;">{{ $title }}</td></tr>
    @endisset
    @foreach ($rows as $label => $value)
        <tr>
            <td style="padding:11px 0 11px 20px;{{ $loop->last ? '' : 'border-bottom:1px solid #e6eeed;' }}font-size:13px;line-height:20px;color:#5d6b6a;width:38%;vertical-align:top;">{{ $label }}</td>
            <td style="padding:11px 20px 11px 12px;{{ $loop->last ? '' : 'border-bottom:1px solid #e6eeed;' }}font-size:14px;line-height:20px;font-weight:600;color:{{ ($highlight ?? null) === $label ? '#95532a' : '#1f2b2b' }};vertical-align:top;">{!! $value instanceof \Illuminate\Support\HtmlString ? $value : nl2br(e($value)) !!}</td>
        </tr>
    @endforeach
</table>
