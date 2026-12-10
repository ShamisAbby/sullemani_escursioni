@extends('layouts.admin')
@section('title', $review->exists ? 'Edit review' : 'Import review')
@section('content')
<x-admin.page-header :title="$review->exists ? 'Edit review' : 'Import a verified review'" :back="route('admin.reviews.index')" />
@unless ($review->exists)
    <div class="mb-5 max-w-3xl rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">Only enter real reviews written by customers, for which you can name the source (customer email, review platform…). Check that the platform's terms allow republishing. Never invent reviews.</div>
@endunless
<form method="POST" action="{{ $review->exists ? route('admin.reviews.update', $review) : route('admin.reviews.store') }}" class="a-card a-card-pad grid max-w-3xl gap-4 sm:grid-cols-2">
    @csrf @if ($review->exists) @method('PUT') @endif
    <input type="hidden" name="source" value="{{ $review->source ?? 'imported' }}">
    <x-admin.select name="tour_id" label="Tour" :options="$tours->pluck('title', 'id')->all()" :value="$review->tour_id" placeholder="General review" class="sm:col-span-2" />
    <x-admin.input name="name" label="Display name" :value="$review->name" required />
    <x-admin.input name="email" type="email" label="Email (not published)" :value="$review->email" />
    <x-admin.input name="country" label="City / country" :value="$review->country" />
    <x-admin.select name="rating" label="Rating" :options="[5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']" :value="$review->rating" required />
    <x-admin.input name="title" label="Title" :value="$review->title" required class="sm:col-span-2" />
    <x-admin.textarea name="body" label="Text" :value="$review->body" rows="6" required class="sm:col-span-2" />
    <x-admin.input name="travel_date" type="date" label="Travel date" :value="$review->travel_date?->toDateString()" />
    <x-admin.input name="source_note" label="Verifiable source" :value="$review->source_note" :required="$review->source !== 'website'" help="Required for imported reviews." />
    <div class="sm:col-span-2"><button class="a-btn a-btn-primary">Save</button></div>
</form>
@endsection
