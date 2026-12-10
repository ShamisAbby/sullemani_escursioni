@extends('layouts.public')

@php
    $wa = \App\Support\Settings::whatsappUrl();
    $tours = \App\Models\Tour::published()->ordered()->get(['id', 'title']);
    $phone = $site['company_phone'] ?? '';
    $email = $site['company_email'] ?? '';
    $faqs = \App\Models\Faq::general()->published()->orderBy('sort_order')->take(4)->get();

    // Quick contact cards: only channels that are really configured in Settings
    $channels = array_values(array_filter([
        $wa ? ['whatsapp', 'WhatsApp', 'Il modo più veloce per scriverci', 'Scrivici su WhatsApp', $wa, true, 'bg-[#1f7a4d]'] : null,
        $email ? ['mail', 'Email', $email, 'Invia un\'email', 'mailto:'.$email, false, 'bg-lagoon-600'] : null,
        $phone ? ['phone', 'Telefono', $phone, 'Chiamaci', 'tel:'.preg_replace('/[^0-9+]/', '', $phone), false, 'bg-lagoon-600'] : null,
        ['send', 'Preventivo', 'Una proposta su misura, senza impegno', 'Richiedi un preventivo', route('quote'), false, 'bg-clay-500'],
    ]));
@endphp

@section('content')
{{-- Header --}}
<section class="relative isolate overflow-hidden bg-lagoon-800 pb-28 text-white">
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-lagoon-700 via-lagoon-800 to-lagoon-900"></div>
    <div class="absolute -right-32 -top-40 -z-10 size-[34rem] rounded-full bg-lagoon-500/30 blur-3xl"></div>
    <div class="absolute -bottom-48 left-1/4 -z-10 size-[26rem] rounded-full bg-clay-500/15 blur-3xl"></div>
    <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute right-10 top-1/2 -z-10 hidden w-[min(30rem,40vw)] -translate-y-1/2 opacity-[0.08] md:block">
    <div class="page-intro container-site py-16 lg:py-20">
        <x-breadcrumbs :seo="$seo" light />
        <p class="mt-8 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-300"><span class="h-px w-8 bg-clay-300"></span> Parliamone</p>
        <h1 class="mt-4 max-w-3xl text-4xl leading-tight sm:text-6xl">{{ $page?->title ?: 'Contatti' }}</h1>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-lagoon-50/90">{{ $page?->excerpt ?: 'Hai una domanda su un\'escursione o vuoi organizzare il tuo soggiorno a Zanzibar? Scrivici: ti rispondiamo personalmente.' }}</p>
    </div>
</section>

{{-- Quick contact cards --}}
<section class="relative z-10 -mt-20">
    <div class="container-site">
        @php $solo = count($channels) === 1; @endphp
        <ul class="grid gap-3 sm:gap-4 {{ $solo ? '' : 'grid-cols-2' }} {{ count($channels) >= 4 ? 'lg:grid-cols-4' : (count($channels) === 3 ? 'lg:grid-cols-3' : '') }}" data-reveal-group>
            @foreach ($channels as [$icon, $title, $text, $cta, $href, $external, $tone])
                <li data-reveal>
                    <a href="{{ $href }}" @if ($external) target="_blank" rel="noopener" @endif
                       class="group flex h-full flex-col rounded-2xl bg-white {{ $solo ? 'p-6' : 'p-4 sm:p-6' }} {{ $solo ? 'sm:flex-row sm:items-center sm:gap-6 sm:p-7' : '' }} shadow-[0_20px_50px_-24px_rgb(16_46_50/0.35)] ring-1 ring-mist transition duration-300 hover:-translate-y-1 hover:shadow-[0_26px_50px_-22px_rgb(16_46_50/0.45)]">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl text-white sm:size-12 {{ $tone }} transition-transform duration-300 group-hover:-rotate-6 group-hover:scale-110"><x-icon :name="$icon" class="size-6" /></span>
                        <span class="{{ $solo ? 'sm:flex-1' : '' }}">
                            <span class="mt-4 block font-semibold text-lagoon-800 sm:mt-5 sm:text-lg {{ $solo ? 'sm:mt-0' : '' }}">{{ $solo ? 'Richiedi un preventivo personalizzato' : $title }}</span>
                            <span class="mt-1 block break-words text-sm text-stone sm:text-[0.95rem] {{ $solo ? '' : 'max-sm:hidden' }}">{{ $solo ? 'Raccontaci date, numero di persone ed esperienze che ti interessano: ti rispondiamo personalmente con una proposta su misura, senza impegno.' : $text }}</span>
                        </span>
                        @if ($solo)
                            <span class="btn btn-primary mt-5 shrink-0 sm:mt-0">{{ $cta }} <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" /></span>
                        @else
                            <span class="mt-auto inline-flex items-center gap-1.5 pt-3 text-sm font-semibold sm:pt-5 text-lagoon-600 group-hover:text-lagoon-800">{{ $cta }} <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" /></span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- Form + info --}}
<div class="container-site grid items-start gap-10 py-16 lg:grid-cols-12 lg:gap-12 lg:py-20">
    <section class="rounded-[1.75rem] bg-white p-6 shadow-[0_1px_2px_rgb(16_46_50/0.04),0_14px_40px_-20px_rgb(16_46_50/0.25)] ring-1 ring-mist sm:p-10 lg:col-span-8" data-reveal>
        <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600"><span class="h-px w-8 bg-clay-300"></span> Modulo di contatto</p>
        <h2 class="mt-3 text-3xl text-lagoon-800">Scrivici un messaggio</h2>
        <p class="mt-2 text-stone">Compila il modulo: il messaggio arriva direttamente al nostro team e ricevi subito un'email di conferma.</p>
        @if ($page?->body)<div class="prose-site mt-6">{!! $page->renderedBody() !!}</div>@endif
        <div class="mt-8">
            @include('public._inquiry-form', ['action' => route('inquiries.store'), 'tours' => $tours, 'selectedTour' => null])
        </div>
    </section>

    <aside class="space-y-6 lg:sticky lg:top-28 lg:col-span-4" data-reveal>
        <div class="rounded-2xl bg-lagoon-50 p-7">
            <h2 class="text-xl text-lagoon-800">Come rispondiamo</h2>
            <ul class="mt-5 space-y-5 text-[0.95rem]">
                @foreach ([
                    ['chat', 'Risposta personale', 'Ogni messaggio è letto e seguito dal nostro team, non da un sistema automatico.'],
                    ['calendar', 'Disponibilità verificata', 'Controlliamo le date prima di confermare qualsiasi escursione.'],
                    ['shield', 'Nessun impegno', 'Chiedere informazioni o un preventivo è gratuito e senza pagamenti online.'],
                ] as [$icon, $title, $text])
                    <li class="flex gap-3.5">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-lagoon-600 ring-1 ring-lagoon-100"><x-icon :name="$icon" class="size-4" /></span>
                        <span><span class="block font-semibold text-ink">{{ $title }}</span><span class="mt-0.5 block text-sm text-stone">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if (! empty($site['company_address']) || ! empty($site['company_hours']))
            <div class="rounded-2xl bg-white p-7 ring-1 ring-mist">
                <h2 class="text-xl text-lagoon-800">Dove e quando</h2>
                <ul class="mt-4 space-y-3 text-[0.95rem] text-ink">
                    @if (! empty($site['company_address']))<li class="flex gap-3"><x-icon name="pin" class="mt-0.5 size-5 shrink-0 text-clay-500" />{{ $site['company_address'] }}</li>@endif
                    @if (! empty($site['company_hours']))<li class="flex gap-3"><x-icon name="clock" class="mt-0.5 size-5 shrink-0 text-clay-500" />{{ $site['company_hours'] }}</li>@endif
                </ul>
            </div>
        @endif

        @if ($faqs->isNotEmpty())
            <div class="rounded-2xl bg-white p-7 ring-1 ring-mist" x-data="{ open: null }">
                <h2 class="text-xl text-lagoon-800">Domande frequenti</h2>
                <ul class="mt-3 divide-y divide-mist">
                    @foreach ($faqs as $faq)
                        <li>
                            <button type="button" class="flex w-full items-start justify-between gap-3 py-3.5 text-left text-[0.95rem] font-semibold text-ink hover:text-lagoon-700" @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}" :aria-expanded="open === {{ $loop->index }}">
                                {{ $faq->question }}
                                <x-icon name="chevron-down" class="mt-0.5 size-4 shrink-0 text-stone transition-transform" ::class="open === {{ $loop->index }} && 'rotate-180'" />
                            </button>
                            <div x-show="open === {{ $loop->index }}" x-collapse x-cloak class="pb-4 text-sm leading-relaxed text-stone">{{ $faq->answer }}</div>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('faq') }}" class="arrow-link mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-lagoon-600 hover:text-lagoon-800">Tutte le domande <x-icon name="chevron-right" class="size-4" /></a>
            </div>
        @endif
    </aside>
</div>
@endsection
