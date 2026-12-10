@if ($faqs->isNotEmpty())
    <section class="bg-lagoon-50 py-20 lg:py-24">
        <div class="container-site grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-4" data-reveal>
                <h2 class="text-3xl text-lagoon-800 sm:text-4xl">{{ $section->title }}</h2>
                @if ($section->subtitle)<p class="mt-4 text-stone">{{ $section->subtitle }}</p>@endif
                <a href="{{ route('faq') }}" class="arrow-link mt-6 inline-flex items-center gap-1.5 font-semibold text-lagoon-600 hover:text-lagoon-800">Tutte le domande <x-icon name="chevron-right" class="size-4" /></a>
            </div>
            <div class="lg:col-span-8" data-reveal>
                @include('public._faq-list', ['faqs' => $faqs])
            </div>
        </div>
    </section>
    @endif
