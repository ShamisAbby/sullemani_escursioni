<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageView;
use App\Support\Analytics;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'periodo' => ['nullable', 'in:'.implode(',', array_keys(Analytics::PERIODS))],
            'dal' => ['nullable', 'date_format:Y-m-d'],
            'al' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $analytics = Analytics::fromRequest($request, 'month');

        return view('admin.analytics.index', [
            'analytics' => $analytics,
            'summary' => $analytics->summary(),
            'locations' => $analytics->locations(10),
            'series' => $analytics->series(),
            'topPages' => $analytics->topPages(10),
            'topTours' => $analytics->topTours(8),
            'sources' => $analytics->sources(8),
            'devices' => $analytics->devices(),
            'languages' => $analytics->languages(6),
            'live' => Analytics::liveVisitors(),
            'trackingSince' => PageView::min('viewed_on'),
        ]);
    }
}
