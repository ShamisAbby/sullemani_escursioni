@props(['faqs'])
<div class="divide-y divide-mist border-y border-mist" x-data="{ open: null }">
    @foreach ($faqs as $faq)
        <div>
            <h3 class="font-sans text-base">
                <button type="button" class="flex w-full items-start justify-between gap-6 py-5 text-left text-[1.05rem] font-semibold text-lagoon-800 hover:text-lagoon-500"
                        @click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}" :aria-expanded="open === {{ $faq->id }}" aria-controls="faq-{{ $faq->id }}">
                    <span>{{ $faq->question }}</span>
                    <x-icon name="chevron-down" class="mt-1 size-5 shrink-0 transition-transform" x-bind:class="open === {{ $faq->id }} && 'rotate-180'" />
                </button>
            </h3>
            <div id="faq-{{ $faq->id }}" x-show="open === {{ $faq->id }}" x-collapse x-cloak>
                <div class="pb-6 pr-10 text-stone">{!! nl2br(e($faq->answer)) !!}</div>
            </div>
        </div>
    @endforeach
</div>
