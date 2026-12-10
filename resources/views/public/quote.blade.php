@extends('layouts.public')

@section('content')
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">{{ $page?->title ?: 'Richiedi un preventivo' }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-stone">{{ $page?->excerpt ?: 'Indicaci le escursioni che ti interessano, le date e il numero di viaggiatori: ti invieremo una proposta con disponibilità e prezzi.' }}</p>
    </div>
</section>

<div class="container-site grid gap-14 py-14 lg:grid-cols-12">
    <div class="lg:col-span-7">
        @include('public._inquiry-form', [
            'prefix' => 'qp',
            'action' => route('quote.store'),
            'tours' => $tours,
            'selectedTour' => $selectedTour,
            'submit' => 'Richiedi il preventivo',
            'placeholder' => 'Es. siamo in due, alloggiamo a Kiwengwa dal 3 al 12 marzo e vorremmo fare Safari Blue e un safari di un giorno.',
        ])
    </div>
    <aside class="lg:col-span-4 lg:col-start-9">
        <div class="rounded-card border border-mist bg-white p-7">
            <h2 class="text-2xl text-lagoon-800">Cosa succede dopo</h2>
            <ol class="mt-5 space-y-5">
                @foreach ([
                    ['Riceviamo la richiesta', 'Ti arriva subito un\'email di conferma di ricezione.'],
                    ['Verifichiamo la disponibilità', 'Controlliamo date e servizi per il tuo gruppo.'],
                    ['Ti inviamo la proposta', 'Con prezzi e dettagli, via email o WhatsApp.'],
                ] as $i => [$title, $text])
                    <li class="flex gap-4">
                        <span class="font-display text-2xl leading-none text-clay-500">{{ $i + 1 }}</span>
                        <span><span class="block font-semibold text-lagoon-800">{{ $title }}</span><span class="text-[0.95rem] text-stone">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ol>
        </div>
    </aside>
</div>
@endsection
