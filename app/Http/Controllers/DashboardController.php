<?php

namespace App\Http\Controllers;

use App\Enums\CaseStatus;
use App\Models\CrimeCase;
use App\Models\Evidence;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $visibleCases = CrimeCase::visibleTo($user);

        if ($user->cannot('viewAny', CrimeCase::class)) {
            $visibleCases->whereNull('id');
        }

        $countsByStatus = (clone $visibleCases)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statistics = [
            ['label' => 'Total Cases', 'value' => (clone $visibleCases)->count(), 'note' => 'Cases visible to you', 'accent' => 'bg-indigo-500'],
            ['label' => 'Open Cases', 'value' => (int) $countsByStatus->get(CaseStatus::Open->value, 0), 'note' => 'Awaiting action', 'accent' => 'bg-amber-500'],
            ['label' => 'Under Investigation', 'value' => (int) $countsByStatus->get(CaseStatus::UnderInvestigation->value, 0), 'note' => 'Active investigations', 'accent' => 'bg-sky-500'],
            ['label' => 'Judgment Recorded', 'value' => (int) $countsByStatus->get(CaseStatus::JudgmentRecorded->value, 0), 'note' => 'Awaiting closure', 'accent' => 'bg-violet-500'],
            ['label' => 'Closed Cases', 'value' => (int) $countsByStatus->get(CaseStatus::Closed->value, 0), 'note' => 'Resolved cases', 'accent' => 'bg-emerald-500'],
        ];

        $recentCases = (clone $visibleCases)
            ->with(['investigator:id,name', 'crimeCategory.parent.parent'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $mappedCasesQuery = (clone $visibleCases)->withCoordinates();
        $mappedCasesCount = (clone $mappedCasesQuery)->count();
        $mappedCases = (clone $mappedCasesQuery)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'title', 'location', 'latitude', 'longitude', 'status']);

        $investigationActivity = (clone $visibleCases)
            ->where(function (Builder $query): void {
                $query->whereIn('status', [
                    CaseStatus::UnderInvestigation->value,
                    CaseStatus::JudgmentRecorded->value,
                    CaseStatus::Closed->value,
                ])->orWhereNotNull('investigation_notes');
            })
            ->with(['investigator:id,name', 'creator:id,name'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $crimeTypeMix = (clone $visibleCases)
            ->select('crime_type')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('crime_type')
            ->orderByDesc('total')
            ->orderBy('crime_type')
            ->limit(5)
            ->get()
            ->map(fn (CrimeCase $case): array => [
                'label' => (string) $case->crime_type,
                'total' => (int) $case->getAttribute('total'),
            ])
            ->all();

        $currentMonth = now()->startOfMonth();
        $monthlyCounts = (clone $visibleCases)
            ->where('created_at', '>=', $currentMonth->copy()->subMonths(5))
            ->get(['created_at'])
            ->countBy(fn (CrimeCase $case): string => $case->created_at?->format('Y-m') ?? 'unknown');

        $monthlyVolume = collect(range(0, 5))
            ->map(function (int $offset) use ($currentMonth, $monthlyCounts): array {
                $month = $currentMonth->copy()->subMonths(5 - $offset);
                $key = $month->format('Y-m');

                return [
                    'month' => $key,
                    'label' => $month->format('M'),
                    'total' => (int) $monthlyCounts->get($key, 0),
                ];
            })
            ->all();

        $unassignedCases = (clone $visibleCases)->whereNull('investigator_id')->count();
        $assignedCases = max(0, $statistics[0]['value'] - $unassignedCases);

        $navigation = $this->navigationFor($user);

        return view('dashboard', compact(
            'statistics',
            'recentCases',
            'mappedCases',
            'mappedCasesCount',
            'investigationActivity',
            'crimeTypeMix',
            'monthlyVolume',
            'assignedCases',
            'unassignedCases',
            'navigation',
        ));
    }

    /**
     * @return array<int, array{label: string, url: ?string}>
     */
    private function navigationFor(User $user): array
    {
        $navigation = [
            ['label' => 'Dashboard', 'url' => route('dashboard')],
        ];

        if ($user->can('create', CrimeCase::class)) {
            $navigation[] = ['label' => 'Crime Reports', 'url' => route('cases.create')];
        }

        $navigation[] = ['label' => 'Cases', 'url' => route('cases.index')];

        if ($user->can('manage-users')) {
            $navigation[] = ['label' => 'User Management', 'url' => route('users.index')];
            $navigation[] = ['label' => 'Officers', 'url' => route('officers.index')];
        }

        $navigation[] = ['label' => 'Suspects', 'url' => route('suspects.index')];
        $navigation[] = ['label' => 'Victims', 'url' => route('victims.index')];
        $navigation[] = ['label' => 'Evidence', 'url' => $user->can('viewAny', Evidence::class) ? route('evidence.index') : null];
        $navigation[] = ['label' => 'Reports', 'url' => route('reports.index')];

        return $navigation;
    }
}
