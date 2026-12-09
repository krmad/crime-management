<?php

namespace App;

use App\Models\CrimeCase;
use App\Models\PreventionThreshold;
use App\Models\PreventionThresholdAlert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ThresholdMonitor
{
    /**
     * @return array<int, PreventionThresholdAlert>
     */
    public function check(?Carbon $now = null): array
    {
        $now = $now ?? now();
        $created = [];

        PreventionThreshold::query()
            ->active()
            ->orderBy('area_key')
            ->chunkById(100, function (Collection $thresholds) use ($now, &$created): void {
                foreach ($thresholds as $threshold) {
                    $areaKey = AreaNormalizer::normalize($threshold->area_key);

                    if ($areaKey === null) {
                        continue;
                    }

                    $cooldownUntil = $now->copy()->subMinutes($threshold->cooldown_minutes);

                    if (PreventionThresholdAlert::query()
                        ->where('threshold_id', $threshold->getKey())
                        ->where('area_key', $areaKey)
                        ->where('created_at', '>=', $cooldownUntil)
                        ->exists()) {
                        continue;
                    }

                    $windowStart = $now->copy()->subMinutes($threshold->window_minutes);
                    $incidentCount = CrimeCase::query()
                        ->where('area_key', $areaKey)
                        ->where(function (Builder $query) use ($windowStart, $now): void {
                            $query->whereBetween('created_at', [$windowStart, $now])
                                ->orWhereBetween('incident_date', [$windowStart, $now]);
                        })
                        ->count();

                    if ($incidentCount < $threshold->incident_count) {
                        continue;
                    }

                    $created[] = PreventionThresholdAlert::query()->create([
                        'threshold_id' => $threshold->getKey(),
                        'area_key' => $areaKey,
                        'window_start' => $windowStart,
                        'window_end' => $now,
                        'incident_count' => $incidentCount,
                        'threshold_count' => $threshold->incident_count,
                        'window_minutes' => $threshold->window_minutes,
                    ]);
                }
            });

        return $created;
    }
}
