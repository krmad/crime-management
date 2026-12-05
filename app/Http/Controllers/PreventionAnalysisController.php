<?php

namespace App\Http\Controllers;

use App\PreventionAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PreventionAnalysisController extends Controller
{
    public function hotspots(Request $request, PreventionAnalytics $analytics): View
    {
        Gate::authorize('view-prevention');

        $hotspots = $analytics->hotspots(
            $request->user(),
            (int) config('prevention.analysis_days'),
            (int) config('prevention.hotspot_limit'),
        );

        return view('prevention.hotspots', compact('hotspots'));
    }

    public function trends(Request $request, PreventionAnalytics $analytics): View
    {
        Gate::authorize('view-prevention');

        $trends = $analytics->trends(
            $request->user(),
            (int) config('prevention.analysis_days'),
            (int) config('prevention.trend_periods'),
            (int) config('prevention.hotspot_limit'),
        );

        return view('prevention.trends', compact('trends'));
    }

    public function patrols(Request $request, PreventionAnalytics $analytics): View
    {
        Gate::authorize('view-prevention');

        $recommendations = $analytics->patrols(
            $request->user(),
            (int) config('prevention.analysis_days'),
            (int) config('prevention.patrol_window_hours'),
            (int) config('prevention.patrol_limit'),
        );

        return view('prevention.patrols', compact('recommendations'));
    }
}
