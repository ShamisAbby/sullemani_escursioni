<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\Review;
use App\Models\Tour;
use App\Support\Seo;
use App\Support\Settings;

class HomeController extends Controller
{
    public function index()
    {
        $sections = HomeSection::where('is_visible', true)->orderBy('sort_order')->get()->keyBy('key')->toBase();

        $tourWith = ['featuredImage', 'images.media', 'category', 'destination', 'options'];

        $featured = Tour::published()->with($tourWith)->where('is_featured', true)->ordered()->get();

        $zanzibarTours = $featured->filter(fn (Tour $t) => $t->destination?->region !== 'tanzania')->values();
        $safariTours = $featured->filter(fn (Tour $t) => $t->destination?->region === 'tanzania')->values();

        $destinations = Destination::published()->with('image')->withCount(['tours' => fn ($q) => $q->published()])
            ->ordered()->get()->filter(fn ($d) => $d->tours_count > 0)->take(8);

        $reviews = Review::approved()->with('tour')->latest()->take(6)->get();
        $faqIds = $sections->get('faq')?->data['faq_ids'] ?? [];
        $faqs = Faq::general()->published()->when($faqIds, fn ($q) => $q->whereIn('id', $faqIds))->orderBy('sort_order')->take(6)->get();

        $seo = Seo::make(Settings::get('seo_default_title'), Settings::get('seo_default_description'))
            ->canonical(route('home'))
            ->schema($this->organizationSchema())
            ->schema([
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => Settings::get('company_name'),
                'url' => route('home'),
                'inLanguage' => 'it-IT',
            ]);

        return view('public.home', compact('sections', 'zanzibarTours', 'safariTours', 'destinations', 'reviews', 'faqs', 'seo'));
    }

    protected function organizationSchema(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            'name' => Settings::get('company_name'),
            'url' => route('home'),
            'logo' => asset('images/logo.png'),
            'image' => asset('images/logo.png'),
            'areaServed' => ['Zanzibar', 'Tanzania'],
            'knowsLanguage' => ['it'],
        ];

        // Only verified data entered by the administrators is published.
        if ($email = Settings::get('company_email')) {
            $schema['email'] = $email;
        }
        if ($phone = Settings::get('company_phone')) {
            $schema['telephone'] = $phone;
        }
        if ($address = Settings::get('company_address')) {
            $schema['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressRegion' => 'Zanzibar', 'addressCountry' => 'TZ'];
        }
        if ($links = array_values(Settings::socialLinks())) {
            $schema['sameAs'] = $links;
        }

        return $schema;
    }
}
