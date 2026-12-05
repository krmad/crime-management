<?php

namespace App;

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use App\Models\GunshotAlertAudit;
use App\Models\GunshotSensor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GunshotDeduplicator
{
    /**
     * @param  array{detected_at: string, latitude: numeric, longitude: numeric, confidence: numeric, audio_url?: ?string}  $data
     */
    public function ingest(GunshotSensor $sensor, array $data, bool $isTest = false): GunshotAlert
    {
        $detectedAt = Carbon::parse($data['detected_at'])->utc();
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];
        $confidence = (float) $data['confidence'];
        $windowSeconds = max(1, (int) config('gunshot.dedup_window_seconds'));
        $radiusMeters = (float) config('gunshot.dedup_radius_meters');
        $minimumConfidence = (float) config('gunshot.minimum_confidence');

        return DB::transaction(function () use (
            $sensor,
            $data,
            $detectedAt,
            $latitude,
            $longitude,
            $confidence,
            $windowSeconds,
            $radiusMeters,
            $minimumConfidence,
            $isTest,
        ): GunshotAlert {
            $matchIds = $this->matchingAlertIds($detectedAt, $latitude, $longitude, $windowSeconds, $radiusMeters);

            $dedupGroupId = $this->mergeIntoGroup($matchIds);

            $alert = GunshotAlert::query()->create([
                'sensor_id' => $sensor->getKey(),
                'detected_at' => $detectedAt,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'confidence' => $confidence,
                'audio_url' => $data['audio_url'] ?? null,
                'status' => GunshotAlertStatus::New,
                'dedup_group_id' => $dedupGroupId,
                'is_primary' => false,
                'low_confidence' => $confidence < $minimumConfidence,
                'linked_case_id' => null,
                'is_test' => $isTest,
            ]);

            $this->syncPrimary($dedupGroupId);

            $audit = new GunshotAlertAudit;
            $audit->alert_id = $alert->getKey();
            $audit->user_id = null;
            $audit->from_status = null;
            $audit->to_status = GunshotAlertStatus::New;
            $audit->note = 'Ingested from sensor.';
            $audit->created_at = now()->utc();
            $audit->save();

            return $alert->refresh();
        });
    }

    private function matchingAlertIds(
        Carbon $detectedAt,
        float $latitude,
        float $longitude,
        int $windowSeconds,
        float $radiusMeters,
    ): Collection {
        return GunshotAlert::query()
            ->whereBetween('detected_at', [
                $detectedAt->copy()->subSeconds($windowSeconds)->toDateTimeString(),
                $detectedAt->copy()->addSeconds($windowSeconds)->toDateTimeString(),
            ])
            ->get(['id', 'latitude', 'longitude', 'dedup_group_id'])
            ->map(fn (GunshotAlert $alert): array => [
                'id' => $alert->getKey(),
                'group' => $alert->dedup_group_id,
                'distance' => $this->distanceMeters(
                    $latitude,
                    $longitude,
                    (float) $alert->latitude,
                    (float) $alert->longitude,
                ),
            ])
            ->filter(fn (array $candidate): bool => $candidate['distance'] <= $radiusMeters)
            ->sortBy('distance')
            ->values();
    }

    /**
     * @param  Collection<int, array{id: int, group: ?string, distance: float}>  $matches
     */
    private function mergeIntoGroup(Collection $matches): string
    {
        $groups = $matches
            ->pluck('group')
            ->filter(fn (?string $group): bool => filled($group))
            ->unique()
            ->values();

        $dedupGroupId = $groups->first() ?? (string) Str::uuid();
        $matchIds = $matches->pluck('id');

        if ($matchIds->isNotEmpty()) {
            GunshotAlert::query()
                ->whereIn('id', $matchIds)
                ->where(function ($query) use ($dedupGroupId): void {
                    $query->whereNull('dedup_group_id')
                        ->orWhere('dedup_group_id', '!=', $dedupGroupId);
                })
                ->update(['dedup_group_id' => $dedupGroupId]);
        }

        $otherGroups = $groups->reject(fn (string $group): bool => $group === $dedupGroupId);

        if ($otherGroups->isNotEmpty()) {
            GunshotAlert::query()
                ->whereIn('dedup_group_id', $otherGroups->all())
                ->update(['dedup_group_id' => $dedupGroupId]);
        }

        return $dedupGroupId;
    }

    private function syncPrimary(string $dedupGroupId): void
    {
        $primaryId = GunshotAlert::query()
            ->where('dedup_group_id', $dedupGroupId)
            ->orderByDesc('confidence')
            ->orderBy('detected_at')
            ->orderBy('id')
            ->value('id');

        GunshotAlert::query()
            ->where('dedup_group_id', $dedupGroupId)
            ->update(['is_primary' => false]);

        if ($primaryId !== null) {
            GunshotAlert::query()->whereKey($primaryId)->update(['is_primary' => true]);
        }
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}
