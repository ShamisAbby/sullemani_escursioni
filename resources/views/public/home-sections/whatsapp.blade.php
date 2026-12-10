<section class="container-site py-20 lg:py-24">
        <div data-reveal class="relative overflow-hidden rounded-card bg-lagoon-700 px-6 py-14 text-white sm:px-12 lg:px-16">
            <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-10 -right-6 w-72 opacity-10 sm:w-96">
            <div class="relative max-w-2xl">
                <h2 class="text-3xl sm:text-4xl">{{ $section->title }}</h2>
                @if ($section->subtitle)<p class="mt-4 text-lg text-lagoon-50/90">{{ $section->subtitle }}</p>@endif
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="whatsapp" /> Scrivici su WhatsApp</a>
                    @endif
                    <a href="{{ route('quote') }}" class="btn btn-light">Richiedi un preventivo</a>
                </div>
            </div>
        </div>
    </section>
