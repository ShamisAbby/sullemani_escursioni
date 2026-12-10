{{--
    Branded email layout (table-based, inline styles: works in Gmail, Outlook, Apple Mail).
    Sections: preheader, eyebrow, heading, intro, content.  Variables: $lang ('it' | 'en'), $tone ('lagoon' | 'success' | 'clay').
--}}
@php
    $s = \App\Support\Settings::all();
    $lang = $lang ?? 'it';
    $tone = $tone ?? 'lagoon';
    $accent = ['lagoon' => '#dba27b', 'success' => '#7fd1a8', 'clay' => '#f5e1d2'][$tone] ?? '#dba27b';
    $site = rtrim(route('home'), '/');
    $waDigits = \App\Support\Settings::whatsappDigits();
    $t = $lang === 'en'
        ? ['help' => 'Questions?', 'help_text' => 'Reply to this email or contact the team.', 'wa' => 'WhatsApp', 'mail' => 'Email', 'phone' => 'Phone', 'why' => 'Automatic message from the '.$s['company_name'].' website.']
        : ['help' => 'Hai domande?', 'help_text' => 'Rispondi a questa email oppure scrivici: ti aiutiamo volentieri.', 'wa' => 'WhatsApp', 'mail' => 'Email', 'phone' => 'Telefono', 'why' => 'Hai ricevuto questa email in seguito a una richiesta fatta sul sito '.$s['company_name'].'.'];
    $socials = array_filter([
        'Instagram' => $s['social_instagram'], 'Facebook' => $s['social_facebook'], 'TikTok' => $s['social_tiktok'],
        'YouTube' => $s['social_youtube'], 'Tripadvisor' => $s['social_tripadvisor'],
    ]);
    $serif = "Georgia,'Times New Roman',serif";
    $sans = "-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $s['company_name'] }}</title>
    <style>
        body { margin:0; padding:0; -webkit-text-size-adjust:100%; }
        a { color:#236168; }
        @media (max-width: 620px) {
            .px { padding-left:22px !important; padding-right:22px !important; }
            .h1 { font-size:25px !important; line-height:32px !important; }
            .stack { display:block !important; width:100% !important; }
            .stack-gap { padding-top:10px !important; padding-left:0 !important; }
            .btn a { display:block !important; }
            .stack-left { text-align:left !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#edf3f2;">
{{-- Preview text shown in the inbox list --}}
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#edf3f2;opacity:0;">@yield('preheader')&#8199;&#65279;&#847;&#8199;&#65279;&#847;&#8199;&#65279;&#847;&#8199;&#65279;&#847;</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#edf3f2;">
<tr><td align="center" style="padding:28px 12px 36px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">

        {{-- ===== Header + hero ===== --}}
        <tr><td style="background:#102e32;background-image:linear-gradient(135deg,#163e43 0%,#102e32 100%);border-radius:18px 18px 0 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr><td class="px" style="padding:26px 36px 0;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                        <td style="vertical-align:middle;"><img src="{{ asset('images/logo-mark-white.png') }}" alt="" width="44" style="display:block;width:44px;height:auto;border:0;"></td>
                        <td style="vertical-align:middle;padding-left:12px;font-family:{{ $serif }};">
                            <div style="font-size:19px;line-height:22px;color:#ffffff;">{{ \Illuminate\Support\Str::of($s['company_name'])->before(' Zanzibar') }}</div>
                            <div style="font-family:{{ $sans }};font-size:11px;line-height:16px;letter-spacing:1.6px;text-transform:uppercase;color:#a9cfd1;">Zanzibar · Tanzania</div>
                        </td>
                    </tr></table>
                </td></tr>
                <tr><td class="px" style="padding:34px 36px 34px;font-family:{{ $sans }};">
                    @hasSection('eyebrow')
                        <div style="font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:{{ $accent }};">@yield('eyebrow')</div>
                    @endif
                    <h1 class="h1" style="margin:10px 0 0;font-family:{{ $serif }};font-weight:normal;font-size:30px;line-height:38px;color:#ffffff;">@yield('heading')</h1>
                    @hasSection('intro')
                        <p style="margin:12px 0 0;font-size:16px;line-height:25px;color:#d5e8e8;">@yield('intro')</p>
                    @endif
                </td></tr>
            </table>
        </td></tr>
        <tr><td style="height:5px;line-height:5px;font-size:0;background:{{ $tone === 'success' ? '#2f9e6b' : ($tone === 'clay' ? '#ae6433' : '#ae6433') }};">&nbsp;</td></tr>

        {{-- ===== Body ===== --}}
        <tr><td class="px" style="background:#ffffff;padding:34px 36px 30px;font-family:{{ $sans }};font-size:15px;line-height:24px;color:#1f2b2b;">
            @yield('content')
        </td></tr>

        {{-- ===== Help strip ===== --}}
        @if (($showHelp ?? $lang !== 'en') && ($waDigits || $s['company_email'] || $s['company_phone']))
        <tr><td class="px" style="background:#f5f9f8;padding:22px 36px;border-top:1px solid #dce8e6;font-family:{{ $sans }};">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
                <td class="stack" style="vertical-align:middle;">
                    <div style="font-family:{{ $serif }};font-size:17px;line-height:24px;color:#163e43;">{{ $t['help'] }}</div>
                    <div style="font-size:13px;line-height:20px;color:#5d6b6a;">{{ $t['help_text'] }}</div>
                </td>
                <td class="stack stack-gap stack-left" align="right" style="vertical-align:middle;padding-left:16px;white-space:nowrap;">
                    @if ($waDigits)
                        <a href="https://wa.me/{{ $waDigits }}" style="display:inline-block;background:#1f8f5a;color:#ffffff;font-size:13px;font-weight:700;line-height:18px;text-decoration:none;padding:10px 16px;border-radius:999px;">{{ $t['wa'] }}</a>
                    @endif
                    @if ($s['company_email'])
                        <a href="mailto:{{ $s['company_email'] }}" style="display:inline-block;margin-left:6px;background:#ffffff;color:#236168;font-size:13px;font-weight:700;line-height:18px;text-decoration:none;padding:9px 15px;border-radius:999px;border:1px solid #a9cfd1;">{{ $t['mail'] }}</a>
                    @endif
                </td>
            </tr></table>
        </td></tr>
        @endif

        {{-- ===== Footer ===== --}}
        <tr><td style="background:#ffffff;border-radius:0 0 18px 18px;height:14px;line-height:14px;font-size:0;">&nbsp;</td></tr>
        <tr><td class="px" align="center" style="padding:24px 36px 0;font-family:{{ $sans }};font-size:12px;line-height:19px;color:#6f7d7c;">
            <div style="font-family:{{ $serif }};font-size:15px;color:#163e43;">{{ $s['company_name'] }}</div>
            @if ($s['company_address'])<div>{{ $s['company_address'] }}</div>@endif
            <div>
                @if ($s['company_phone']){{ $t['phone'] }}: {{ $s['company_phone'] }} · @endif
                @if ($s['whatsapp_number'])WhatsApp: {{ $s['whatsapp_number'] }} · @endif
                <a href="{{ $site }}" style="color:#236168;text-decoration:none;">{{ preg_replace('#^https?://(www\.)?#', '', $site) }}</a>
            </div>
            @if ($socials)
                <div style="margin-top:8px;">
                    @foreach ($socials as $name => $url)<a href="{{ $url }}" style="color:#236168;text-decoration:none;font-weight:600;">{{ $name }}</a>@if (! $loop->last) &nbsp;·&nbsp; @endif @endforeach
                </div>
            @endif
            @if ($s['company_legal_name'] || $s['company_registration'])
                <div style="margin-top:8px;">{{ $s['company_legal_name'] }}@if ($s['company_legal_name'] && $s['company_registration']) · @endif{{ $s['company_registration'] }}</div>
            @endif
            <div style="margin-top:10px;color:#93a09f;">{{ $t['why'] }}</div>
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
