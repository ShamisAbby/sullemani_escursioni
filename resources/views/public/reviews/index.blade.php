@extends('layouts.public')

@section('content')
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">Recensioni dei viaggiatori</h1>
        @if ($stats && $stats->total > 0)
            <p class="mt-4 text-lg text-stone"><span class="font-display text-3xl text-lagoon-800">{{ number_format($stats->average, 1, ',', '') }}</span> su 5 · {{ $stats->total }} {{ $stats->total == 1 ? 'recensione verificata' : 'recensioni verificate' }}</p>
        @else
            <p class="mt-4 max-w-2xl text-lg text-stone">Qui pubblichiamo solo recensioni reali di chi ha partecipato alle nostre escursioni, dopo una verifica del nostro team.</p>
        @endif
    </div>
</section>

<section class="container-site py-14">
    @if ($reviews->isEmpty())
        <p class="max-w-xl text-stone">Non ci sono ancora recensioni pubblicate. Sei stato in escursione con noi? Sii il primo a raccontarla.</p>
    @else
        <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($reviews as $review)
                @include('public.reviews._review', ['review' => $review])
            @endforeach
        </div>
        <div class="mt-12">{{ $reviews->links() }}</div>
    @endif

    <div class="max-w-3xl" id="recensioni">
        @include('public.reviews._form', ['action' => route('reviews.store'), 'tour' => null, 'tours' => $tours])
    </div>
</section>
@endsection
