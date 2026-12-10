<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Page;
use App\Support\Seo;

class PageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::published()->where('slug', $slug)->where('template', '!=', 'system')->firstOrFail();
        $page->load(['heroImage', 'ogImage']);

        $seo = Seo::make($page->seo_title ?: $page->title, $page->seo_description ?: ($page->excerpt ?: strip_tags((string) $page->body)))
            ->canonical(route('pages.show', $page->slug))
            ->image($page->ogImage ?? $page->heroImage)
            ->breadcrumbs([[$page->title, route('pages.show', $page->slug)]]);

        return view('public.page', compact('page', 'seo'));
    }

    public function faq()
    {
        $page = Page::where('slug', 'faq')->first();
        $faqs = Faq::general()->published()->orderBy('sort_order')->get()->groupBy(fn ($f) => $f->group ?: 'Informazioni generali');

        $seo = Seo::make($page?->seo_title ?: 'Domande frequenti', $page?->seo_description ?: 'Risposte alle domande più frequenti su escursioni a Zanzibar, safari in Tanzania e richieste di prenotazione.')
            ->canonical(route('faq'))
            ->breadcrumbs([['FAQ', route('faq')]]);

        // FAQPage markup is kept honest: only real, visible questions and answers.
        if ($faqs->flatten()->isNotEmpty()) {
            $seo->schema([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqs->flatten()->map(fn (Faq $f) => [
                    '@type' => 'Question',
                    'name' => $f->question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f->answer)],
                ])->values()->all(),
            ]);
        }

        return view('public.faq', compact('page', 'faqs', 'seo'));
    }
}
