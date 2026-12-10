@extends('layouts.public')

@section('content')
<section class="container-site py-20 lg:py-28">
    <div class="mx-auto max-w-2xl text-center">
        <svg class="draw-check mx-auto size-24 text-lagoon-500" viewBox="0 0 52 52" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg>
        <h1 class="hero-step mt-8 text-4xl text-lagoon-800 sm:text-5xl" style="--step:3">Grazie per la tua richiesta!</h1>
        <p class="mt-5 text-lg text-stone">Abbiamo ricevuto la tua richiesta di prenotazione. Il nostro team verificherà la disponibilità e ti contatterà al più presto per confermarla.</p>
        @if ($reference)
            <div class="mx-auto mt-8 inline-block rounded-card border border-mist bg-white px-8 py-5">
                <p class="text-sm text-stone">Codice della richiesta</p>
                <p class="mt-1 font-display text-3xl tracking-wide text-lagoon-800">{{ $reference }}</p>
            </div>
            <p class="mt-6 text-[0.95rem] text-stone">Ti abbiamo inviato un'email con il riepilogo. Se non la trovi, controlla la cartella spam.</p>
            @if ($statusUrl)
                <p class="mt-2 text-[0.95rem]"><a href="{{ $statusUrl }}" class="text-lagoon-600 underline">Visualizza lo stato della richiesta</a></p>
            @endif
        @endif
        <p class="mt-6 rounded-md bg-lagoon-50 px-4 py-3 text-[0.95rem] text-lagoon-800">La prenotazione sarà definitiva solo dopo la nostra conferma scritta.</p>
        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ route('tours.index') }}" class="btn btn-outline">Scopri altre escursioni</a>
            <a href="{{ route('home') }}" class="btn btn-teal">Torna alla home</a>
        </div>
    </div>
</section>
@endsection
