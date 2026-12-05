<?php

namespace App\Http\Controllers;

use App\AreaNormalizer;
use App\Enums\CampaignStatus;
use App\Http\Requests\StorePreventionCampaignRequest;
use App\Http\Requests\UpdatePreventionCampaignRequest;
use App\Models\PreventionCampaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PreventionCampaignController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PreventionCampaign::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(CampaignStatus::class)],
            'area' => ['nullable', 'string', 'max:255'],
        ]);

        $areaKey = AreaNormalizer::normalize($filters['area'] ?? null);

        $campaigns = PreventionCampaign::query()
            ->with('creator')
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('status', $filters['status']),
            )
            ->when(
                filled($areaKey),
                fn ($query) => $query->where('area_key', 'like', '%'.$areaKey.'%'),
            )
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('campaigns.index', compact('campaigns', 'filters'));
    }

    public function create(): View
    {
        Gate::authorize('create', PreventionCampaign::class);

        return view('campaigns.create');
    }

    public function store(StorePreventionCampaignRequest $request): RedirectResponse
    {
        $campaign = PreventionCampaign::query()->create(
            $request->safe()->only([
                'title',
                'description',
                'area_key',
                'start_date',
                'end_date',
                'status',
            ]) + ['created_by' => $request->user()?->getKey()],
        );

        return redirect()->route('campaigns.show', $campaign)->with('status', 'campaign-created');
    }

    public function show(PreventionCampaign $campaign): View
    {
        Gate::authorize('view', $campaign);

        return view('campaigns.show', compact('campaign'));
    }

    public function edit(PreventionCampaign $campaign): View
    {
        Gate::authorize('update', $campaign);

        return view('campaigns.edit', compact('campaign'));
    }

    public function update(UpdatePreventionCampaignRequest $request, PreventionCampaign $campaign): RedirectResponse
    {
        $campaign->update($request->safe()->only([
            'title',
            'description',
            'area_key',
            'start_date',
            'end_date',
            'status',
        ]));

        return redirect()->route('campaigns.show', $campaign)->with('status', 'campaign-updated');
    }

    public function destroy(PreventionCampaign $campaign): RedirectResponse
    {
        Gate::authorize('delete', $campaign);

        $campaign->delete();

        return redirect()->route('campaigns.index')->with('status', 'campaign-deleted');
    }
}
