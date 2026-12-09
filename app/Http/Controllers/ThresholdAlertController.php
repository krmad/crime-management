<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateThresholdAlertRequest;
use App\Models\PreventionThresholdAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ThresholdAlertController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-prevention');

        $showAcknowledged = $request->boolean('acknowledged');

        $alerts = PreventionThresholdAlert::query()
            ->with(['threshold', 'acknowledger'])
            ->when(! $showAcknowledged, fn ($query) => $query->whereNull('acknowledged_at'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $acknowledgedCount = PreventionThresholdAlert::query()->whereNotNull('acknowledged_at')->count();

        return view('threshold-alerts.index', compact('alerts', 'showAcknowledged', 'acknowledgedCount'));
    }

    public function update(UpdateThresholdAlertRequest $request, PreventionThresholdAlert $thresholdAlert): RedirectResponse
    {
        if ($thresholdAlert->acknowledged_at === null) {
            $thresholdAlert->forceFill([
                'acknowledged_by' => $request->user()?->getKey(),
                'acknowledged_at' => now(),
            ])->save();
        }

        return redirect()->route('threshold-alerts.index')->with('status', 'threshold-alert-acknowledged');
    }
}
