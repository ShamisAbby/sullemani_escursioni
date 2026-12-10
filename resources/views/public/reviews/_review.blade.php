<figure class="flex h-full flex-col rounded-card border border-mist bg-white p-6" data-reveal>
    <div class="flex items-center gap-0.5 text-clay-500" aria-label="Valutazione {{ $review->rating }} su 5">
        @for ($i = 1; $i <= 5; $i++)
            <x-icon name="star" class="size-4 {{ $i <= $review->rating ? 'fill-current' : 'opacity-30' }}" />
        @endfor
    </div>
    <blockquote class="mt-4 flex-1">
        <p class="font-display text-lg text-lagoon-800">{{ $review->title }}</p>
        <p class="mt-2 text-[0.95rem] text-stone">{{ \Illuminate\Support\Str::limit($review->body, 420) }}</p>
    </blockquote>
    <figcaption class="mt-5 border-t border-mist pt-4 text-sm">
        <span class="font-semibold text-ink">{{ $review->name }}</span>@if ($review->country)<span class="text-stone">, {{ $review->country }}</span>@endif
        <span class="block text-stone">
            @if ($review->tour && $review->tour->isPublished())
                <a href="{{ route('tours.show', $review->tour) }}" class="hover:underline">{{ $review->tour->title }}</a> ·
            @endif
            {{ ($review->travel_date ?? $review->created_at)->translatedFormat('F Y') }}
        </span>
    </figcaption>
</figure>
