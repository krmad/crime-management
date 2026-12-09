<?php

namespace App;

use App\Models\GunshotAlert;
use Illuminate\Support\Str;

class GunshotAlertPresenter
{
    /**
     * @return array{
     *     id: int,
     *     url: string,
     *     sensor: string,
     *     area: string,
     *     status: string,
     *     status_label: string,
     *     confidence: float,
     *     low_confidence: bool,
     *     is_test: bool,
     *     latitude: float,
     *     longitude: float,
     *     detected_at: ?string,
     *     detected_at_local: ?string,
     *     dedup_group_id: ?string
     * }
     */
    public function present(GunshotAlert $alert): array
    {
        $alert->loadMissing('sensor');
        $detectedAt = $alert->detected_at?->copy()->timezone(config('app.timezone'));

        return [
            'id' => (int) $alert->getKey(),
            'url' => route('gunshots.show', $alert),
            'sensor' => (string) $alert->sensor?->name,
            'area' => Str::headline((string) $alert->sensor?->area_key),
            'status' => $alert->status->value,
            'status_label' => $alert->status->label(),
            'confidence' => (float) $alert->confidence,
            'low_confidence' => (bool) $alert->low_confidence,
            'is_test' => (bool) $alert->is_test,
            'latitude' => (float) $alert->latitude,
            'longitude' => (float) $alert->longitude,
            'detected_at' => $alert->detected_at?->toIso8601ZuluString(),
            'detected_at_local' => $detectedAt?->format('M d, Y H:i'),
            'dedup_group_id' => $alert->dedup_group_id,
        ];
    }
}
