<?php

namespace App\Http\Controllers;

use App\Enums\ThresholdAuditAction;
use App\Http\Requests\StorePreventionThresholdRequest;
use App\Http\Requests\UpdatePreventionThresholdRequest;
use App\Models\PreventionThreshold;
use App\Models\PreventionThresholdAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PreventionThresholdController extends Controller
{
    private const AUDIT_FIELDS = [
        'area_key',
        'window_minutes',
        'incident_count',
        'cooldown_minutes',
        'is_active',
    ];

    public function index(): View
    {
        Gate::authorize('manage-thresholds');

        $thresholds = PreventionThreshold::query()
            ->with(['creator', 'updater'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        return view('thresholds.index', compact('thresholds'));
    }

    public function create(): View
    {
        Gate::authorize('manage-thresholds');

        return view('thresholds.create');
    }

    public function store(StorePreventionThresholdRequest $request): RedirectResponse
    {
        $threshold = DB::transaction(function () use ($request): PreventionThreshold {
            $threshold = PreventionThreshold::query()->create(
                $request->safe()->only(self::AUDIT_FIELDS) + [
                    'created_by' => $request->user()?->getKey(),
                    'updated_by' => $request->user()?->getKey(),
                ],
            );

            $this->recordAudit(
                $threshold->getKey(),
                (string) $threshold->area_key,
                ThresholdAuditAction::Created,
                ['after' => $this->snapshot($threshold)],
                $request->user()?->getKey(),
            );

            return $threshold;
        });

        return redirect()->route('thresholds.index')->with('status', 'threshold-created');
    }

    public function show(PreventionThreshold $threshold): View
    {
        Gate::authorize('manage-thresholds');

        $threshold->load(['creator', 'updater', 'audits' => fn ($query) => $query->latest('occurred_at')->limit(20)]);

        return view('thresholds.show', compact('threshold'));
    }

    public function edit(PreventionThreshold $threshold): View
    {
        Gate::authorize('manage-thresholds');

        return view('thresholds.edit', compact('threshold'));
    }

    public function update(UpdatePreventionThresholdRequest $request, PreventionThreshold $threshold): RedirectResponse
    {
        $before = $this->snapshot($threshold);
        $wasActive = (bool) $threshold->is_active;

        DB::transaction(function () use ($request, $threshold, $before, $wasActive): void {
            $threshold->update(
                $request->safe()->only(self::AUDIT_FIELDS) + ['updated_by' => $request->user()?->getKey()],
            );

            $after = $this->snapshot($threshold);

            $action = match (true) {
                ! $wasActive && $after['is_active'] => ThresholdAuditAction::Activated,
                $wasActive && ! $after['is_active'] => ThresholdAuditAction::Deactivated,
                default => ThresholdAuditAction::Updated,
            };

            $this->recordAudit(
                $threshold->getKey(),
                (string) $threshold->area_key,
                $action,
                ['before' => $before, 'after' => $after],
                $request->user()?->getKey(),
            );
        });

        return redirect()->route('thresholds.index')->with('status', 'threshold-updated');
    }

    public function destroy(PreventionThreshold $threshold): RedirectResponse
    {
        Gate::authorize('manage-thresholds');

        $before = $this->snapshot($threshold);
        $areaKey = (string) $threshold->area_key;

        DB::transaction(function () use ($threshold, $before, $areaKey): void {
            $threshold->delete();

            $this->recordAudit(
                null,
                $areaKey,
                ThresholdAuditAction::Deleted,
                ['before' => $before],
                auth()->id(),
            );
        });

        return redirect()->route('thresholds.index')->with('status', 'threshold-deleted');
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(PreventionThreshold $threshold): array
    {
        return $threshold->only(self::AUDIT_FIELDS);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function recordAudit(
        ?int $thresholdId,
        string $areaKey,
        ThresholdAuditAction $action,
        array $changes,
        ?int $actorId,
    ): void {
        $audit = new PreventionThresholdAudit;
        $audit->threshold_id = $thresholdId;
        $audit->area_key = $areaKey;
        $audit->action = $action;
        $audit->changes = $changes;
        $audit->actor_id = $actorId;
        $audit->occurred_at = now();
        $audit->save();
    }
}
