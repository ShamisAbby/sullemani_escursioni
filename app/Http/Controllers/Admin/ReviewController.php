<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Tour;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('stato', 'pending');

        $reviews = Review::with(['tour', 'moderator'])
            ->when($status !== 'tutte', fn ($q) => $q->where('status', $status))
            ->latest()->paginate(25)->withQueryString();

        $counts = Review::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.reviews.index', compact('reviews', 'counts', 'status'));
    }

    /** Manual entry is only for reviews imported from a verifiable source (e.g. an email or a review platform). */
    public function create()
    {
        return view('admin.reviews.form', ['review' => new Review(['source' => 'imported', 'rating' => 5]), 'tours' => Tour::ordered()->get(['id', 'title'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $review = new Review($data);
        $review->status = ReviewStatus::Pending;
        $review->save();
        ActivityLogger::log('review.imported', "Review imported from {$review->name}", $review);

        return redirect()->route('admin.reviews.index')->with('success', 'Review saved as "to moderate".');
    }

    public function edit(Review $review)
    {
        return view('admin.reviews.form', ['review' => $review, 'tours' => Tour::ordered()->get(['id', 'title'])]);
    }

    public function update(Request $request, Review $review)
    {
        $review->fill($this->validated($request, $review->source !== 'website'))->save();
        ActivityLogger::log('review.updated', "Review by {$review->name} edited", $review);

        return redirect()->route('admin.reviews.index', ['stato' => $review->status->value])->with('success', 'Review updated.');
    }

    public function moderate(Request $request, Review $review)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected', 'pending'])]]);

        $review->status = ReviewStatus::from($data['status']);
        $review->moderated_by = $request->user()->id;
        $review->moderated_at = now();
        $review->save();

        ActivityLogger::log('review.moderated', "Review by {$review->name}: {$review->status->label()}", $review);

        return back()->with('success', 'Review '.mb_strtolower($review->status->label()).'.');
    }

    public function destroy(Review $review)
    {
        $review->delete();
        ActivityLogger::log('review.deleted', "Review by {$review->name} deleted");

        return back()->with('success', 'Review deleted.');
    }

    protected function validated(Request $request, bool $imported): array
    {
        return $request->validate([
            'tour_id' => ['nullable', 'integer', 'exists:tours,id'],
            'name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:190'],
            'country' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
            'travel_date' => ['nullable', 'date'],
            'source' => ['required', Rule::in(['website', 'imported'])],
            'source_note' => [$imported ? 'required' : 'nullable', 'string', 'max:255'],
        ], ['source_note.required' => 'Enter the verifiable source of the review (e.g. "Customer email of 12/03/2026" or a Tripadvisor link).']);
    }
}
