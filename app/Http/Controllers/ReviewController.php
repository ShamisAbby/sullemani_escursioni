<?php

namespace App\Http\Controllers;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\Tour;
use App\Support\Seo;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::approved()->with('tour')->latest()->paginate(12);
        $stats = Review::approved()->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
        $tours = Tour::published()->ordered()->get(['id', 'title']);

        $seo = Seo::make('Recensioni dei viaggiatori', 'Leggi le recensioni dei viaggiatori che hanno partecipato alle escursioni di Sullemani Escursioni Zanzibar e lascia la tua.')
            ->canonical(route('reviews.index'))
            ->breadcrumbs([['Recensioni', route('reviews.index')]]);

        return view('public.reviews.index', compact('reviews', 'stats', 'tours', 'seo'));
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function storeForTour(Request $request, Tour $tour)
    {
        return $this->save($request, $tour);
    }

    /** Reviews are always stored as "pending" and published only after moderation. */
    protected function save(Request $request, ?Tour $tour)
    {
        if (SpamGuard::isSpam($request)) {
            return back()->with('review_sent', true);
        }
        SpamGuard::assertHumanTiming($request, 'review');

        $data = $request->validateWithBag('review', [
            'tour_id' => ['nullable', 'integer', Rule::exists('tours', 'id')->where('status', 'published')],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'country' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:20', 'max:3000'],
            'travel_date' => ['nullable', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')],
            'privacy' => ['accepted'],
        ], [
            'privacy.accepted' => 'Per inviare la recensione devi accettare l\'informativa sulla privacy.',
            'body.min' => 'Racconta un po\' di più la tua esperienza (almeno 20 caratteri).',
        ], [
            'name' => 'nome',
            'rating' => 'valutazione',
            'title' => 'titolo',
            'body' => 'recensione',
            'travel_date' => 'mese del viaggio',
        ]);

        if ($tour) {
            abort_unless($tour->isPublished(), 404);
        }

        $review = new Review([
            'tour_id' => $tour?->id ?? ($data['tour_id'] ?? null),
            'name' => $data['name'],
            'email' => $data['email'],
            'country' => $data['country'] ?? null,
            'rating' => $data['rating'],
            'title' => $data['title'],
            'body' => $data['body'],
            'travel_date' => isset($data['travel_date']) ? $data['travel_date'].'-01' : null,
            'source' => 'website',
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
        ]);
        $review->status = ReviewStatus::Pending;
        $review->save();

        return back()->with('review_sent', true)->withFragment('recensioni');
    }
}
