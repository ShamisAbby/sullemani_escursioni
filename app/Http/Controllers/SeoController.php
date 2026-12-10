<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Tour;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = [
                ['loc' => route('home'), 'lastmod' => null, 'priority' => '1.0'],
                ['loc' => route('tours.index'), 'lastmod' => null, 'priority' => '0.9'],
                ['loc' => route('destinations.index'), 'lastmod' => null, 'priority' => '0.7'],
                ['loc' => route('tours.private'), 'lastmod' => null, 'priority' => '0.6'],
                ['loc' => route('reviews.index'), 'lastmod' => null, 'priority' => '0.5'],
                ['loc' => route('faq'), 'lastmod' => null, 'priority' => '0.5'],
                ['loc' => route('contact'), 'lastmod' => null, 'priority' => '0.5'],
                ['loc' => route('quote'), 'lastmod' => null, 'priority' => '0.6'],
            ];

            foreach (Tour::published()->get(['slug', 'updated_at']) as $tour) {
                $urls[] = ['loc' => route('tours.show', $tour), 'lastmod' => $tour->updated_at, 'priority' => '0.8'];
            }
            foreach (Category::published()->get(['slug', 'updated_at']) as $c) {
                $urls[] = ['loc' => route('categories.show', $c), 'lastmod' => $c->updated_at, 'priority' => '0.7'];
            }
            foreach (Destination::published()->get(['slug', 'updated_at']) as $d) {
                $urls[] = ['loc' => route('destinations.show', $d), 'lastmod' => $d->updated_at, 'priority' => '0.6'];
            }
            foreach (Page::published()->where('template', '!=', 'system')->get(['slug', 'updated_at']) as $p) {
                $urls[] = ['loc' => route('pages.show', $p->slug), 'lastmod' => $p->updated_at, 'priority' => '0.4'];
            }

            return view('seo.sitemap', compact('urls'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /prenotazione/', 'Disallow: /grazie-prenotazione', 'Disallow: /grazie-contatto', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
