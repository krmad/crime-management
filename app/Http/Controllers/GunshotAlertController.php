<?php

namespace App\Http\Controllers;

use App\AreaNormalizer;
use App\Enums\GunshotAlertStatus;
use App\Enums\GunshotSensorStatus;
use App\GunshotAlertLifecycle;
use App\GunshotAlertLinker;
use App\GunshotAlertPresenter;
use App\GunshotDeduplicator;
use App\Http\Requests\CreateGunshotAlertCaseRequest;
use App\Http\Requests\GunshotAlertHistoryRequest;
use App\Http\Requests\LinkGunshotAlertCaseRequest;
use App\Http\Requests\TransitionGunshotAlertRequest;
use App\Models\CrimeCase;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GunshotAlertController extends Controller
{
    public function index(Request $request, GunshotAlertPresenter $presenter): View
    {
        Gate::authorize('viewAny', GunshotAlert::class);

        $activeStatuses = [
            GunshotAlertStatus::New->value,
            GunshotAlertStatus::Acknowledged->value,
            GunshotAlertStatus::Dispatched->value,
        ];

        $activeQuery = GunshotAlert::query()
            ->where('is_primary', true)
            ->where('low_confidence', false)
            ->whereIn('status', $activeStatuses);

        $activeCount = (clone $activeQuery)->count();
        $unacknowledgedCount = (clone $activeQuery)
            ->where('status', GunshotAlertStatus::New->value)
            ->count();

        $alerts = (clone $activeQuery)
            ->with('sensor:id,name,area_key,status,last_heartbeat_at')
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->paginate(10);

        $mapAlerts = (clone $activeQuery)
            ->with('sensor:id,name,area_key')
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (GunshotAlert $alert): array => $presenter->present($alert))
            ->values()
            ->all();

        return view('gunshots.index', compact(
            'alerts',
            'activeCount',
            'unacknowledgedCount',
            'mapAlerts',
        ));
    }

    public function history(GunshotAlertHistoryRequest $request): View
    {
        $filters = $request->validated();

        $baseQuery = $this->historyQuery($filters);

        $resolvedCount = (clone $baseQuery)
            ->where('status', GunshotAlertStatus::Resolved->value)
            ->count();
        $falseAlarmCount = (clone $baseQuery)
            ->where('status', GunshotAlertStatus::FalseAlarm->value)
            ->count();
        $outcomeCount = $resolvedCount + $falseAlarmCount;
        $falsePositiveRate = $outcomeCount > 0
            ? round($falseAlarmCount / $outcomeCount * 100, 1)
            : null;

        $alertsQuery = clone $baseQuery;

        if (filled($filters['status'] ?? null)) {
            $alertsQuery->where('status', $filters['status']);
        }

        $alerts = $alertsQuery
            ->with('sensor:id,name,area_key')
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->paginate((int) config('gunshot.history_per_page'))
            ->withQueryString();

        $sensors = GunshotSensor::query()->orderBy('name')->get(['id', 'name']);
        $totalCount = (clone $baseQuery)->count();

        return view('gunshots.history', compact(
            'alerts',
            'sensors',
            'filters',
            'falsePositiveRate',
            'falseAlarmCount',
            'resolvedCount',
            'totalCount',
        ));
    }

    public function show(Request $request, GunshotAlert $gunshotAlert): View
    {
        Gate::authorize('view', $gunshotAlert);

        $gunshotAlert->load([
            'sensor',
            'linkedCase',
            'audits' => fn ($query) => $query->with('user:id,name')->orderBy('created_at')->orderBy('id'),
        ]);

        $dedupGroup = GunshotAlert::query()
            ->where('dedup_group_id', $gunshotAlert->dedup_group_id)
            ->with('sensor:id,name,area_key')
            ->orderByDesc('is_primary')
            ->orderBy('detected_at')
            ->orderBy('id')
            ->get();

        $linkableCases = CrimeCase::visibleTo($request->user())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'title', 'location', 'created_at']);

        $allowedTransitions = $gunshotAlert->status->allowedTransitions();

        return view('gunshots.show', compact(
            'gunshotAlert',
            'dedupGroup',
            'linkableCases',
            'allowedTransitions',
        ));
    }

    public function acknowledge(
        TransitionGunshotAlertRequest $request,
        GunshotAlert $gunshotAlert,
        GunshotAlertLifecycle $lifecycle,
    ): RedirectResponse {
        Gate::authorize('acknowledge', $gunshotAlert);

        return $this->applyTransition(
            $request,
            $gunshotAlert,
            GunshotAlertStatus::Acknowledged,
            'gunshot-alert-acknowledged',
            $lifecycle,
        );
    }

    public function dispatch(
        TransitionGunshotAlertRequest $request,
        GunshotAlert $gunshotAlert,
        GunshotAlertLifecycle $lifecycle,
    ): RedirectResponse {
        Gate::authorize('dispatch', $gunshotAlert);

        return $this->applyTransition(
            $request,
            $gunshotAlert,
            GunshotAlertStatus::Dispatched,
            'gunshot-alert-dispatched',
            $lifecycle,
        );
    }

    public function resolve(
        TransitionGunshotAlertRequest $request,
        GunshotAlert $gunshotAlert,
        GunshotAlertLifecycle $lifecycle,
    ): RedirectResponse {
        Gate::authorize('resolve', $gunshotAlert);

        return $this->applyTransition(
            $request,
            $gunshotAlert,
            GunshotAlertStatus::Resolved,
            'gunshot-alert-resolved',
            $lifecycle,
        );
    }

    public function markFalseAlarm(
        TransitionGunshotAlertRequest $request,
        GunshotAlert $gunshotAlert,
        GunshotAlertLifecycle $lifecycle,
    ): RedirectResponse {
        Gate::authorize('markFalseAlarm', $gunshotAlert);

        return $this->applyTransition(
            $request,
            $gunshotAlert,
            GunshotAlertStatus::FalseAlarm,
            'gunshot-alert-false-alarm',
            $lifecycle,
        );
    }

    public function linkCase(
        LinkGunshotAlertCaseRequest $request,
        GunshotAlert $gunshotAlert,
        GunshotAlertLinker $linker,
    ): RedirectResponse {
        Gate::authorize('view', $gunshotAlert);

        $case = CrimeCase::query()->findOrFail($request->validated()['case_id']);
        Gate::authorize('view', $case);

        $linker->linkExisting($gunshotAlert, $case, $request->user());

        return redirect()
            ->route('gunshots.show', $gunshotAlert)
            ->with('status', 'gunshot-alert-case-linked');
    }

    public function createCase(
        CreateGunshotAlertCaseRequest $request,
        GunshotAlert $gunshotAlert,
        GunshotAlertLinker $linker,
    ): RedirectResponse {
        Gate::authorize('view', $gunshotAlert);

        $linker->createCase($gunshotAlert, $request->user());

        return redirect()
            ->route('gunshots.show', $gunshotAlert)
            ->with('status', 'gunshot-alert-case-created');
    }

    public function sendTestAlert(
        Request $request,
        GunshotDeduplicator $deduplicator,
    ): RedirectResponse {
        Gate::authorize('manage-gunshot-sensors');

        $sensor = GunshotSensor::query()->firstOrCreate(
            ['name' => 'Demo sensor'],
            [
                'area_key' => 'demo area',
                'latitude' => (float) config('services.map.default_latitude'),
                'longitude' => (float) config('services.map.default_longitude'),
                'status' => GunshotSensorStatus::Active,
            ],
        );

        if (! $sensor->isActive()) {
            $sensor->forceFill(['status' => GunshotSensorStatus::Active])->save();
        }

        $sensor->forceFill(['last_heartbeat_at' => now()->utc()])->save();

        $alert = $deduplicator->ingest($sensor, [
            'detected_at' => now()->utc()->toIso8601String(),
            'latitude' => (float) $sensor->latitude,
            'longitude' => (float) $sensor->longitude,
            'confidence' => 0.99,
            'audio_url' => null,
        ], isTest: true);

        return redirect()
            ->route('gunshots.show', $alert)
            ->with('status', 'gunshot-test-alert-sent');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function historyQuery(array $filters): Builder
    {
        $query = GunshotAlert::query();

        if (filled($filters['from'] ?? null)) {
            $query->where(
                'detected_at',
                '>=',
                Carbon::parse($filters['from'], config('app.timezone'))->startOfDay()->utc(),
            );
        }

        if (filled($filters['to'] ?? null)) {
            $query->where(
                'detected_at',
                '<=',
                Carbon::parse($filters['to'], config('app.timezone'))->endOfDay()->utc(),
            );
        }

        if (filled($filters['sensor_id'] ?? null)) {
            $query->where('sensor_id', (int) $filters['sensor_id']);
        }

        if (filled($filters['area'] ?? null)) {
            $areaKey = AreaNormalizer::normalize((string) $filters['area']);

            $query->whereHas('sensor', fn (Builder $sensorQuery): Builder => $sensorQuery
                ->where('area_key', $areaKey));
        }

        if (filled($filters['confidence'] ?? null)) {
            $query->where('confidence', '>=', (float) $filters['confidence']);
        }

        return $query;
    }

    private function applyTransition(
        TransitionGunshotAlertRequest $request,
        GunshotAlert $alert,
        GunshotAlertStatus $to,
        string $flashKey,
        GunshotAlertLifecycle $lifecycle,
    ): RedirectResponse {
        $validated = $request->validated();

        $lifecycle->transition(
            $alert,
            GunshotAlertStatus::from($validated['from_status']),
            $to,
            $request->user(),
            $validated['note'] ?? null,
        );

        return redirect()
            ->route('gunshots.show', $alert)
            ->with('status', $flashKey);
    }
}
