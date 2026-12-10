@extends('layouts.public')

@section('content')
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">{{ $page?->title ?: 'Domande frequenti' }}</h1>
        @if ($page?->excerpt)<p class="mt-4 max-w-2xl text-lg text-stone">{{ $page->excerpt }}</p>@endif
    </div>
</section>

<div class="container-site grid gap-14 py-14 lg:grid-cols-12">
    <div class="lg:col-span-8">
        @forelse ($faqs as $group => $items)
            <section class="mb-12">
                <h2 class="mb-4 text-2xl text-lagoon-800">{{ $group }}</h2>
                @include('public._faq-list', ['faqs' => $items])
            </section>
        @empty
            <p class="text-stone">Le domande frequenti saranno pubblicate a breve. Nel frattempo puoi scriverci.</p>
        @endforelse
    </div>
    <aside class="lg:col-span-4">
        <div class="rounded-card bg-lagoon-50 p-6 lg:sticky lg:top-24">
            <h2 class="text-2xl text-lagoon-800">Non trovi la risposta?</h2>
            <p class="mt-3 text-stone">Scrivici: rispondiamo personalmente a ogni domanda.</p>
            <div class="mt-5 flex flex-col gap-2">
                @if ($wa = \App\Support\Settings::whatsappUrl())
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="whatsapp" /> WhatsApp</a>
                @endif
                <a href="{{ route('contact') }}" class="btn btn-outline">Contattaci</a>
            </div>
        </div>
    </aside>
</div>
@endsection
