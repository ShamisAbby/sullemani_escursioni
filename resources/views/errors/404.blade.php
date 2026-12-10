@extends('layouts.public', ['seo' => \App\Support\Seo::make('Pagina non trovata', 'La pagina che cerchi non esiste o è stata spostata.')->noindex()])

@section('content')
<section class="container-site py-20 lg:py-28">
    <div class="max-w-2xl">
        <p class="font-display text-7xl text-lagoon-200">404</p>
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">Questa pagina non esiste</h1>
        <p class="mt-5 text-lg text-stone">Forse il link è cambiato o l'escursione non è più disponibile. Da qui puoi ritrovare la strada.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('tours.index') }}" class="btn btn-primary">Vedi tutte le escursioni</a>
            <a href="{{ route('home') }}" class="btn btn-outline">Torna alla home</a>
            <a href="{{ route('contact') }}" class="btn btn-outline">Contattaci</a>
        </div>
    </div>
</section>
@endsection
