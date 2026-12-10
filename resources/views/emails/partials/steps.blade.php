{{-- Progress timeline. $steps: [[title, text], ...]; $done = number of completed steps --}}
<p style="margin:26px 0 12px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#468f95;">{{ $title ?? 'Cosa succede ora' }}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    @foreach ($steps as $i => [$stepTitle, $stepText])
        @php $isDone = $i < $done; $isCurrent = $i === $done; @endphp
        <tr>
            <td style="width:36px;vertical-align:top;padding-bottom:{{ $loop->last ? '0' : '14px' }};">
                <div style="width:28px;height:28px;line-height:28px;border-radius:50%;text-align:center;font-size:13px;font-weight:700;
                    {{ $isDone ? 'background:#2f9e6b;color:#ffffff;' : ($isCurrent ? 'background:#ae6433;color:#ffffff;' : 'background:#eef3f2;color:#93a09f;') }}">{!! $isDone ? '&#10003;' : $i + 1 !!}</div>
            </td>
            <td style="vertical-align:top;padding:3px 0 {{ $loop->last ? '0' : '14px' }} 8px;">
                <div style="font-size:14px;line-height:21px;font-weight:700;color:{{ $isDone || $isCurrent ? '#1f2b2b' : '#6f7d7c' }};">{{ $stepTitle }}</div>
                <div style="font-size:13px;line-height:20px;color:#5d6b6a;">{{ $stepText }}</div>
            </td>
        </tr>
    @endforeach
</table>
