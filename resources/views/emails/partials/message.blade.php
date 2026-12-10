{{-- A message written by a person (customer or staff). $label, $text --}}
<p style="margin:22px 0 8px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#468f95;">{{ $label }}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
    <tr><td style="background:#f5f9f8;border-radius:12px;padding:16px 20px;font-size:15px;line-height:24px;color:#1f2b2b;font-style:italic;border:1px solid #e6eeed;">{!! nl2br(e($text)) !!}</td></tr>
</table>
