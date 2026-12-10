@extends('layouts.public')

@section('content')
<section class="container-site py-20 lg:py-28">
    <div class="mx-auto max-w-2xl text-center">
        <svg class="draw-check mx-auto size-24 text-lagoon-500" viewBox="0 0 52 52" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg>
        <h1 class="hero-step mt-8 text-4xl text-lagoon-800 sm:text-5xl" style="--step:3">Grazie per averci contattato!</h1>
        <p class="mt-5 text-lg text-stone">Abbiamo ricevuto il tuo messaggio e ti risponderemo al più presto. Ti abbiamo inviato anche un'email di conferma.</p>
        @if ($wa = \App\Support\Settings::whatsappUrl())
            <p class="mt-4 text-stone">Hai fretta? Puoi scriverci anche su <a href="{{ $wa }}" target="_blank" rel="noopener" class="text-lagoon-600 underline">WhatsApp</a>.</p>
        @endif
        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ route('tours.index') }}" class="btn btn-outline">Scopri le escursioni</a>
            <a href="{{ route('home') }}" class="btn btn-teal">Torna alla home</a>
        </div>
    </div>
</section>
@endsection
