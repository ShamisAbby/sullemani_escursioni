@extends('layouts.public')

@section('content')
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">{{ $intro?->title ?: 'Escursioni e safari' }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-stone">{{ $intro?->excerpt ?: 'Mare, isole, cultura e natura a Zanzibar, e safari nei parchi della Tanzania. Scegli l\'esperienza e chiedici la disponibilità per le tue date.' }}</p>

        <form method="GET" action="{{ route('tours.index') }}" class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.3fr_auto]" role="search">
            <div>
                <label for="f-cat" class="sr-only">Tipo di esperienza</label>
                <select id="f-cat" name="categoria" class="field-input">
                    <option value="">Tutte le esperienze</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected(($filters['categoria'] ?? '') === $cat->slug)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-dest" class="sr-only">Destinazione</label>
                <select id="f-dest" name="destinazione" class="field-input">
                    <option value="">Tutte le destinazioni</option>
                    @foreach ($destinations as $d)
                        <option value="{{ $d->slug }}" @selected(($filters['destinazione'] ?? '') === $d->slug)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-q" class="sr-only">Cerca</label>
                <input id="f-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cerca: Mnemba, Stone Town, Serengeti…" class="field-input">
            </div>
            <button class="btn btn-teal">Filtra</button>
        </form>
    </div>
</section>

<section class="container-site py-14">
    @if ($tours->isEmpty())
        <div class="max-w-xl py-10">
            <h2 class="text-2xl text-lagoon-800">Nessuna esperienza corrisponde ai filtri</h2>
            <p class="mt-3 text-stone">Prova a togliere un filtro, oppure descrivici il viaggio che hai in mente: prepariamo una proposta su misura.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('tours.index') }}" class="btn btn-outline">Mostra tutte</a>
                <a href="{{ route('quote') }}" class="btn btn-primary">Richiedi un preventivo</a>
            </div>
        </div>
    @else
        <p class="mb-8 text-sm text-stone">{{ $tours->total() }} {{ $tours->total() === 1 ? 'esperienza' : 'esperienze' }}</p>
        <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
            @foreach ($tours as $tour)
                <x-tour-card :tour="$tour" heading-level="h2" />
            @endforeach
        </div>
        <div class="mt-14">{{ $tours->links() }}</div>
    @endif
</section>
@endsection
