<?php

namespace App\Http\Controllers;

use App\Enums\InquiryStatus;
use App\Http\Requests\StoreInquiryRequest;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Tour;
use App\Services\EmailService;
use App\Support\Seo;
use App\Support\Settings;
use App\Support\SpamGuard;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function contact()
    {
        $page = Page::where('slug', 'contatti')->first();
        $seo = Seo::make($page?->seo_title ?: 'Contatti', $page?->seo_description ?: 'Contatta Sullemani Escursioni Zanzibar per informazioni su escursioni, tour privati e safari in Tanzania.')
            ->canonical(route('contact'))
            ->breadcrumbs([['Contatti', route('contact')]]);

        return view('public.contact', compact('page', 'seo'));
    }

    public function quote(Request $request)
    {
        $page = Page::where('slug', 'richiedi-preventivo')->first();
        $tours = Tour::published()->ordered()->get(['id', 'title', 'slug']);
        $selectedTour = $request->integer('tour') ?: null;

        $seo = Seo::make($page?->seo_title ?: 'Richiedi un preventivo', $page?->seo_description ?: 'Richiedi un preventivo gratuito per escursioni a Zanzibar, tour privati e safari in Tanzania.')
            ->canonical(route('quote'))
            ->breadcrumbs([['Richiedi un preventivo', route('quote')]]);

        return view('public.quote', compact('page', 'tours', 'selectedTour', 'seo'));
    }

    public function store(StoreInquiryRequest $request, EmailService $emails)
    {
        if (SpamGuard::isSpam($request)) {
            return redirect()->route('inquiries.thanks');
        }
        SpamGuard::assertHumanTiming($request);

        $data = $request->validated();
        $tour = isset($data['tour_id']) ? Tour::find($data['tour_id']) : null;

        $inquiry = new Inquiry($data);
        $inquiry->tour_id = $tour?->id;
        $inquiry->tour_title = $tour?->title;
        $inquiry->type = $request->routeIs('quote.store') ? 'quote' : 'contact';
        $inquiry->status = InquiryStatus::New;
        $inquiry->privacy_accepted_at = now();
        $inquiry->ip_address = $request->ip();
        $inquiry->save();

        $emails->send('inquiry_received', $inquiry->email, inquiry: $inquiry);
        foreach (Settings::notificationEmails('inquiries') as $address) {
            $emails->send('inquiry_admin', $address, inquiry: $inquiry);
        }

        return redirect()->route('inquiries.thanks')->with('inquiry_sent', true);
    }

    public function thanks()
    {
        $seo = Seo::make('Grazie per averci contattato!', 'Abbiamo ricevuto il tuo messaggio.')->noindex();

        return view('public.inquiries.thanks', compact('seo'));
    }
}
