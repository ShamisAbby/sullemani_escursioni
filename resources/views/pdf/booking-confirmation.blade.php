@php
    use App\Support\Money;
    $s = $settings;
    $included = $tour ? $tour->inclusions->where('type', 'included')->where('needs_review', false) : collect();
    $excluded = $tour ? $tour->inclusions->where('type', 'excluded')->where('needs_review', false) : collect();
    $optionIncluded = $booking->option?->included ?? [];
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<title>Conferma {{ $booking->reference }}</title>
<style>
    @page { margin: 26mm 18mm 22mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1f2b2b; line-height: 1.45; }
    header { position: fixed; top: -18mm; left: 0; right: 0; height: 14mm; }
    footer { position: fixed; bottom: -15mm; left: 0; right: 0; height: 10mm; font-size: 7.5pt; color: #5d6b6a; border-top: 0.6pt solid #dce8e6; padding-top: 2mm; }
    h1 { font-size: 18pt; color: #1c4f55; font-weight: normal; margin: 0 0 2mm; }
    h2 { font-size: 11pt; color: #1c4f55; margin: 7mm 0 2mm; padding-bottom: 1mm; border-bottom: 0.8pt solid #2d737a; }
    table { width: 100%; border-collapse: collapse; }
    .kv td { padding: 2mm 0; border-bottom: 0.5pt solid #dce8e6; vertical-align: top; }
    .kv td.k { width: 38%; color: #5d6b6a; }
    .kv td.v { font-weight: bold; }
    .badge { display: inline-block; background: #2d737a; color: #fff; padding: 1.2mm 3mm; border-radius: 2mm; font-size: 9pt; font-weight: bold; }
    .ref { font-size: 15pt; color: #ae6433; font-weight: bold; letter-spacing: 0.5pt; }
    .note { background: #eef6f6; padding: 3mm 4mm; margin-top: 3mm; }
    ul { margin: 0; padding-left: 5mm; }
    li { margin-bottom: 1mm; }
    .cols td { width: 50%; vertical-align: top; padding-right: 4mm; }
    .muted { color: #5d6b6a; }
    .small { font-size: 8.5pt; }
</style>
</head>
<body>
<header>
    <table><tr>
        <td style="width:50%;">@if ($logo)<img src="{{ $logo }}" style="height:14mm;">@else<strong>{{ $s['company_name'] }}</strong>@endif</td>
        <td style="text-align:right;" class="small muted">{{ $s['company_name'] }}<br>{{ preg_replace('#^https?://#', '', rtrim(route('home'), '/')) }}</td>
    </tr></table>
</header>

<footer>
    <table><tr>
        <td>{{ $s['company_legal_name'] ?: $s['company_name'] }}@if ($s['company_registration']) · {{ $s['company_registration'] }}@endif @if ($s['company_address']) · {{ $s['company_address'] }}@endif</td>
        <td style="text-align:right;">Documento generato il {{ now()->locale('it')->translatedFormat('j F Y') }}</td>
    </tr></table>
</footer>

<table>
    <tr>
        <td>
            <span class="badge">PRENOTAZIONE CONFERMATA</span>
            <h1 style="margin-top:4mm;">Conferma di prenotazione</h1>
            <div class="muted">Gentile {{ $booking->full_name }}, ti confermiamo il servizio descritto di seguito.</div>
        </td>
        <td style="text-align:right; vertical-align:top; width:38%;">
            <div class="small muted">Codice prenotazione</div>
            <div class="ref">{{ $booking->reference }}</div>
            <div class="small muted" style="margin-top:2mm;">Confermata il {{ $booking->confirmed_at->locale('it')->translatedFormat('j F Y') }}</div>
        </td>
    </tr>
</table>

<h2>Dettagli del servizio</h2>
<table class="kv">
    <tr><td class="k">Escursione</td><td class="v">{{ $booking->tour_title }}</td></tr>
    @if ($booking->option_name)<tr><td class="k">Opzione</td><td class="v">{{ $booking->option_name }}</td></tr>@endif
    <tr><td class="k">Data</td><td class="v">{{ $booking->effectiveDate()->locale('it')->translatedFormat('l j F Y') }}</td></tr>
    @if ($tour?->durationText())<tr><td class="k">Durata</td><td class="v">{{ $tour->durationText() }}</td></tr>@endif
    <tr><td class="k">Partecipanti</td><td class="v">{{ $booking->adults }} {{ $booking->adults == 1 ? 'adulto' : 'adulti' }}@if ($booking->children), {{ $booking->children }} {{ $booking->children == 1 ? 'bambino' : 'bambini' }}@endif</td></tr>
    @if ($booking->confirmed_pickup)<tr><td class="k">Ritrovo / pick-up</td><td class="v">{{ $booking->confirmed_pickup }}</td></tr>@endif
    @if ($booking->final_price)
        <tr><td class="k">Prezzo concordato</td><td class="v">{{ Money::format($booking->final_price, $booking->final_currency) }}</td></tr>
    @endif
    @if ($booking->payment_status !== 'unpaid')
        <tr><td class="k">Pagamento</td><td class="v">{{ \App\Models\Booking::PAYMENT_STATUSES[$booking->payment_status] ?? '' }}@if ($booking->amount_paid) ({{ Money::format($booking->amount_paid, $booking->final_currency ?? $booking->currency) }})@endif</td></tr>
    @endif
</table>

<h2>Dati del cliente</h2>
<table class="kv">
    <tr><td class="k">Nome</td><td class="v">{{ $booking->full_name }}</td></tr>
    <tr><td class="k">Email</td><td class="v">{{ $booking->email }}</td></tr>
    <tr><td class="k">Telefono</td><td class="v">{{ $booking->phone }}</td></tr>
</table>

@if ($booking->confirmation_message)
    <div class="note">{!! nl2br(e($booking->confirmation_message)) !!}</div>
@endif

@if ($tour && $tour->itinerary->isNotEmpty())
    <h2>Programma</h2>
    <ul>
        @foreach ($tour->itinerary as $item)
            <li>@if ($item->day_number)<strong>Giorno {{ $item->day_number }}</strong> – @endif @if ($item->time_label){{ $item->time_label }} – @endif<strong>{{ $item->title }}</strong>@if ($item->description): <span class="muted">{{ \Illuminate\Support\Str::limit($item->description, 220) }}</span>@endif</li>
        @endforeach
    </ul>
@elseif ($tour?->summary)
    <h2>L'esperienza</h2>
    <p>{{ $tour->summary }}</p>
@endif

@if ($included->isNotEmpty() || ! empty($optionIncluded) || $excluded->isNotEmpty())
    <table class="cols" style="margin-top:2mm;"><tr>
        <td>
            @if ($included->isNotEmpty() || ! empty($optionIncluded))
                <h2>Incluso</h2>
                <ul>
                    @foreach ($included as $i)<li>{{ $i->text }}</li>@endforeach
                    @foreach ($optionIncluded as $i)<li>{{ $i }}</li>@endforeach
                </ul>
            @endif
        </td>
        <td>
            @if ($excluded->isNotEmpty())
                <h2>Non incluso</h2>
                <ul>@foreach ($excluded as $e)<li>{{ $e->text }}</li>@endforeach</ul>
            @endif
        </td>
    </tr></table>
@endif

@if ($s['whatsapp_number'] || $s['company_phone'] || $s['company_email'])
<h2>Contatti</h2>
<table class="kv">
    @if ($s['whatsapp_number'])<tr><td class="k">WhatsApp</td><td class="v">{{ $s['whatsapp_number'] }}</td></tr>@endif
    @if ($s['company_phone'])<tr><td class="k">Telefono</td><td class="v">{{ $s['company_phone'] }}</td></tr>@endif
    @if ($s['company_email'])<tr><td class="k">Email</td><td class="v">{{ $s['company_email'] }}</td></tr>@endif
</table>
@endif

@if (! empty($s['pdf_terms']))
    <h2>Condizioni</h2>
    <div class="small">{!! nl2br(e($s['pdf_terms'])) !!}</div>
@endif
</body>
</html>
