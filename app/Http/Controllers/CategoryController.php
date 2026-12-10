<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tour;
use App\Support\Seo;

class CategoryController extends Controller
{
    public function show(Category $category)
    {
        abort_unless($category->is_published, 404);

        $tours = Tour::published()->with(TourController::CARD_RELATIONS)
            ->where(fn ($q) => $q->where('category_id', $category->id)
                ->orWhereHas('categories', fn ($c) => $c->whereKey($category->id)))
            ->ordered()->paginate(12);

        $seo = Seo::make($category->seo_title ?: $category->name, $category->seo_description ?: $category->summary)
            ->canonical(route('categories.show', $category))
            ->image($category->ogImage ?? $category->image)
            ->breadcrumbs([['Escursioni', route('tours.index')], [$category->name, route('categories.show', $category)]]);

        if ($tours->currentPage() > 1) {
            $seo->robots = 'noindex,follow';
        }

        $category->load('image');

        return view('public.categories.show', compact('category', 'tours', 'seo'));
    }
}
