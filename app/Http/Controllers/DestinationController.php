<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Page;
use App\Models\Tour;
use App\Support\Seo;

class DestinationController extends Controller
{
    public function index()
    {
        $destinations = Destination::published()->with('image')
            ->withCount(['tours' => fn ($q) => $q->published()])->ordered()->get()->groupBy('region');
        $page = Page::where('slug', 'destinazioni')->first();

        $seo = Seo::make($page?->seo_title ?: 'Destinazioni a Zanzibar e in Tanzania', $page?->seo_description ?: 'Isole, spiagge, foreste e parchi nazionali: scopri le destinazioni delle nostre escursioni a Zanzibar e dei safari in Tanzania.')
            ->canonical(route('destinations.index'))
            ->breadcrumbs([['Destinazioni', route('destinations.index')]]);

        return view('public.destinations.index', compact('destinations', 'page', 'seo'));
    }

    public function show(Destination $destination)
    {
        abort_unless($destination->is_published, 404);

        $tours = Tour::published()->with(TourController::CARD_RELATIONS)
            ->where(fn ($q) => $q->where('destination_id', $destination->id)
                ->orWhereHas('destinations', fn ($d) => $d->whereKey($destination->id)))
            ->ordered()->get();

        $seo = Seo::make($destination->seo_title ?: $destination->name.': escursioni e cosa vedere', $destination->seo_description ?: $destination->summary)
            ->canonical(route('destinations.show', $destination))
            ->image($destination->ogImage ?? $destination->image)
            ->breadcrumbs([['Destinazioni', route('destinations.index')], [$destination->name, route('destinations.show', $destination)]]);

        $destination->load('image');

        return view('public.destinations.show', compact('destination', 'tours', 'seo'));
    }
}
