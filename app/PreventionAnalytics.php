<?php

namespace App;

use App\Models\CrimeCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PreventionAnalytics
{
    /**
     * @return array<int, array{area: string, areaKey: string, crimeType: string, total: int, latitude: ?float, longitude: ?float}>
     */
    public function hotspots(User $user, int $days, int $limit): array
    {
        return $this->cases($user, $days)
            ->filter(fn (CrimeCase $case): bool => filled(AreaNormalizer::normalize($case->area_key)))
            ->groupBy(fn (CrimeCase $case): string => (string) AreaNormalizer::normalize($case->area_key))
            ->map(function (Collection $group): array {
                $areaKey = (string) AreaNormalizer::normalize($group->first()->area_key);
                $crimeTypes = $group->countBy('crime_type');
                $topType = $crimeTypes
                    ->filter(fn (int $count): bool => $count === $crimeTypes->max())
                    ->keys()
                    ->sort()
                    ->first();

                return [
                    'area' => $group->first()->location ?: Str::headline($areaKey),
                    'areaKey' => $areaKey,
                    'crimeType' => (string) $topType,
                    'total' => $group->count(),
                    'latitude' => $this->averageCoordinate($group, 'latitude'),
                    'longitude' => $this->averageCoordinate($group, 'longitude'),
                ];
            })
            ->sortBy([['total', 'desc'], ['area', 'asc']])
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return array{months: array<int, array{key: string, label: string, total: int}>, byType: array<int, array{label: string, current: int, previous: int, indicator: string}>, byArea: array<int, array{label: string, current: int, previous: int, indicator: string}>}
     */
    public function trends(User $user, int $days, int $periods, int $limit): array
    {
        $currentMonth = now()->startOfMonth();
        $months = collect(range(0, $periods - 1))
            ->map(fn (int $offset): string => $currentMonth->copy()->subMonths($periods - 1 - $offset)->format('Y-m'))
            ->all();

        $timezone = $this->timezoneSqlModifier();

        $rows = $this->casesQuery($user, $days)
            ->select('crime_type', 'area_key')
            ->selectRaw("strftime('%Y-%m', COALESCE(incident_date, created_at), ?) as month_key", [$timezone])
            ->selectRaw('COUNT(*) as total')
            ->groupByRaw("crime_type, area_key, strftime('%Y-%m', COALESCE(incident_date, created_at), ?)", [$timezone])
            ->get()
            ->map(fn ($row): array => [
                'month' => (string) $row->month_key,
                'crimeType' => (string) $row->crime_type,
                'area' => $this->areaLabel($row->area_key),
                'total' => (int) $row->total,
            ]);

        $monthlyCounts = $rows
            ->groupBy('month')
            ->map(fn (Collection $group): int => $group->sum('total'));

        $typeCounts = $rows->groupBy('crimeType');
        $areaCounts = $rows->groupBy('area');
        $current = $months[count($months) - 1] ?? '';
        $previous = $months[count($months) - 2] ?? '';

        return [
            'months' => collect($months)
                ->map(fn (string $month): array => [
                    'key' => $month,
                    'label' => Carbon::createFromFormat('Y-m', $month)->format('M'),
                    'total' => (int) $monthlyCounts->get($month, 0),
                ])
                ->all(),
            'byType' => $this->changeRows($typeCounts, $current, $previous, $limit),
            'byArea' => $this->changeRows($areaCounts, $current, $previous, $limit),
        ];
    }

    /**
     * Stored UTC timestamps are converted to the application timezone before
     * the hour and weekday are bucketed, so patrol windows match local time.
     *
     * @return array<int, array{area: string, areaKey: string, dayType: string, window: string, windowStart: int, total: int}>
     */
    public function patrols(User $user, int $days, int $windowHours, int $limit): array
    {
        $windowHours = max(1, min(24, $windowHours));
        $timezone = $this->timezoneSqlModifier();

        return $this->casesQuery($user, $days)
            ->select('area_key')
            ->selectRaw('MIN(location) as area_label')
            ->selectRaw("strftime('%H', COALESCE(incident_date, created_at), ?) as hour_bucket", [$timezone])
            ->selectRaw("strftime('%w', COALESCE(incident_date, created_at), ?) as weekday", [$timezone])
            ->selectRaw('COUNT(*) as total')
            ->whereNotNull('area_key')
            ->where('area_key', '<>', '')
            ->groupByRaw("area_key, strftime('%H', COALESCE(incident_date, created_at), ?), strftime('%w', COALESCE(incident_date, created_at), ?)", [$timezone, $timezone])
            ->get()
            ->groupBy(function ($row) use ($windowHours): string {
                $areaKey = (string) AreaNormalizer::normalize($row->area_key);
                $windowStart = intdiv((int) $row->hour_bucket, $windowHours) * $windowHours;

                return $areaKey.'|'.$windowStart.'|'.$this->dayType((string) $row->weekday);
            })
            ->map(function (Collection $group) use ($windowHours): array {
                $row = $group->first();
                $areaKey = (string) AreaNormalizer::normalize($row->area_key);
                $windowStart = intdiv((int) $row->hour_bucket, $windowHours) * $windowHours;
                $windowEnd = ($windowStart + $windowHours) % 24;

                return [
                    'area' => $row->area_label ?: Str::headline($areaKey),
                    'areaKey' => $areaKey,
                    'dayType' => $this->dayType((string) $row->weekday),
                    'window' => sprintf('%02d:00–%02d:00', $windowStart, $windowEnd),
                    'windowStart' => $windowStart,
                    'total' => (int) $group->sum('total'),
                ];
            })
            ->sortBy([['total', 'desc'], ['area', 'asc'], ['windowStart', 'asc']])
            ->take($limit)
            ->values()
            ->all();
    }

    private function casesQuery(User $user, int $days): Builder
    {
        Gate::forUser($user)->authorize('viewAny', CrimeCase::class);

        $since = now()->subDays(max(1, $days))->utc();

        return CrimeCase::visibleTo($user)
            ->whereRaw('COALESCE(incident_date, created_at) >= ?', [$since->toDateTimeString()]);
    }

    private function timezoneSqlModifier(): string
    {
        return sprintf('%+d minutes', now(config('app.timezone'))->utcOffset());
    }

    private function cases(User $user, int $days): Collection
    {
        return $this->casesQuery($user, $days)
            ->get(['id', 'title', 'location', 'area_key', 'crime_type', 'incident_date', 'created_at', 'latitude', 'longitude']);
    }

    /**
     * @param  Collection<int, CrimeCase>  $group
     */
    private function averageCoordinate(Collection $group, string $column): ?float
    {
        $values = $group
            ->pluck($column)
            ->filter(fn ($value): bool => $value !== null)
            ->map(fn ($value): float => (float) $value);

        return $values->isEmpty() ? null : round($values->average(), 7);
    }

    private function areaLabel(?string $areaKey): string
    {
        $normalized = AreaNormalizer::normalize($areaKey);

        return filled($normalized) ? Str::headline($normalized) : 'Unassigned area';
    }

    /**
     * @param  Collection<string, Collection<int, array{month: string, crimeType: string, area: string, total: int}>>  $counts
     * @return array<int, array{label: string, current: int, previous: int, indicator: string}>
     */
    private function changeRows(Collection $counts, string $current, string $previous, int $limit): array
    {
        return $counts
            ->map(fn (Collection $group, string $label): array => [
                'label' => $label,
                'current' => (int) $group->where('month', $current)->sum('total'),
                'previous' => (int) $group->where('month', $previous)->sum('total'),
            ])
            ->map(fn (array $row): array => $row + [
                'indicator' => $this->indicator($row['current'], $row['previous']),
            ])
            ->sortBy([['current', 'desc'], ['label', 'asc']])
            ->take($limit)
            ->values()
            ->all();
    }

    private function indicator(int $current, int $previous): string
    {
        return match (true) {
            $current > $previous => 'rising',
            $current < $previous => 'falling',
            default => 'steady',
        };
    }

    private function dayType(string $weekday): string
    {
        return in_array($weekday, ['0', '6'], true) ? 'weekend' : 'weekday';
    }
}
