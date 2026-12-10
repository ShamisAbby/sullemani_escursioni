{{-- Status pill. $label, $tone ('pending' | 'success' | 'info') --}}
@php [$bg, $fg] = match ($tone ?? 'info') { 'pending' => ['#fbf3ed', '#95532a'], 'success' => ['#eaf7f0', '#1d6b47'], default => ['#eef6f6', '#1c4f55'] }; @endphp
<span style="display:inline-block;background:{{ $bg }};color:{{ $fg }};font-size:12px;line-height:16px;font-weight:700;padding:6px 12px;border-radius:999px;letter-spacing:.3px;">&#9679;&nbsp; {{ $label }}</span>
