<section class="container-site py-20 lg:py-24">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4" data-reveal>
            <div class="max-w-2xl">
                <h2 class="text-3xl text-lagoon-800 sm:text-4xl">{{ $section->title }}</h2>
                @if ($section->subtitle)<p class="mt-3 text-stone">{{ $section->subtitle }}</p>@endif
            </div>
            <a href="{{ route('reviews.index') }}" class="btn btn-outline">{{ $reviews->isEmpty() ? 'Lascia una recensione' : 'Tutte le recensioni' }}</a>
        </div>
        @if ($reviews->isEmpty())
            <p class="max-w-xl text-stone">Le recensioni dei viaggiatori appariranno qui dopo la verifica del nostro team. Hai già fatto un'escursione con noi? Raccontaci com'è andata.</p>
        @else
            <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($reviews as $review)
                    @include('public.reviews._review', ['review' => $review])
                @endforeach
            </div>
        @endif
    </section>
