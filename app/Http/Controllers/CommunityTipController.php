<?php

namespace App\Http\Controllers;

use App\AreaNormalizer;
use App\Enums\TipStatus;
use App\Http\Requests\StoreCommunityTipRequest;
use App\Http\Requests\UpdateCommunityTipStatusRequest;
use App\Models\CommunityTip;
use App\Models\CommunityTipStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunityTipController extends Controller
{
    public function create(): View
    {
        return view('tips.create');
    }

    public function store(StoreCommunityTipRequest $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()->route('tips.created')->with('tip_token', Str::random(32));
        }

        $tip = CommunityTip::query()->create(
            $request->safe()->only(['description', 'location', 'area_key', 'contact']),
        );

        return redirect()->route('tips.created')->with('tip_token', $tip->tracking_token);
    }

    public function created(): View|RedirectResponse
    {
        $trackingToken = session('tip_token');

        if (! is_string($trackingToken) || $trackingToken === '') {
            return redirect()->route('tips.create');
        }

        return view('tips.created', ['trackingToken' => $trackingToken]);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CommunityTip::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(TipStatus::class)],
            'area' => ['nullable', 'string', 'max:255'],
        ]);

        $areaKey = AreaNormalizer::normalize($filters['area'] ?? null);

        $tips = CommunityTip::query()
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

        return view('tips.index', compact('tips', 'filters'));
    }

    public function show(CommunityTip $communityTip): View
    {
        Gate::authorize('view', $communityTip);

        $communityTip->load(['statusHistories' => fn ($query) => $query->latest('occurred_at')->with('actor')]);

        return view('tips.show', ['tip' => $communityTip]);
    }

    public function updateStatus(UpdateCommunityTipStatusRequest $request, CommunityTip $communityTip): RedirectResponse
    {
        $previousStatus = $communityTip->status;

        DB::transaction(function () use ($request, $communityTip, $previousStatus): void {
            $history = new CommunityTipStatusHistory;
            $history->tip_id = $communityTip->getKey();
            $history->previous_status = $previousStatus;
            $history->new_status = $request->enum('status', TipStatus::class);
            $history->actor_id = $request->user()?->getKey();
            $history->note = $request->input('note');
            $history->occurred_at = now();
            $history->save();

            $communityTip->forceFill([
                'status' => $history->new_status,
                'status_changed_at' => $history->occurred_at,
            ])->save();
        });

        return redirect()->route('tips.show', ['communityTip' => $communityTip])->with('status', 'tip-status-updated');
    }
}
