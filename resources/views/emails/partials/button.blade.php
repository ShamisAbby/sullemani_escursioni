{{-- Bulletproof button. $url, $label, $variant ('primary' | 'secondary') --}}
@php $primary = ($variant ?? 'primary') === 'primary'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" class="btn" style="margin:{{ $margin ?? '26px 0 6px' }};">
    <tr><td align="center" style="border-radius:999px;background:{{ $primary ? '#ae6433' : '#ffffff' }};{{ $primary ? '' : 'border:1.5px solid #236168;' }}">
        <a href="{{ $url }}" target="_blank" style="display:inline-block;padding:{{ $primary ? '14px 30px' : '12px 26px' }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;font-size:15px;line-height:20px;font-weight:700;color:{{ $primary ? '#ffffff' : '#236168' }};text-decoration:none;border-radius:999px;">{{ $label }}&nbsp;&rarr;</a>
    </td></tr>
</table>
