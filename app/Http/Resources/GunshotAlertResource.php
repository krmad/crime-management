<?php

namespace App\Http\Resources;

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GunshotAlert
 */
class GunshotAlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sensor_id' => $this->sensor_id,
            'detected_at' => $this->detected_at?->toIso8601ZuluString(),
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'confidence' => (float) $this->confidence,
            'audio_url' => $this->audio_url,
            'status' => $this->status instanceof GunshotAlertStatus ? $this->status->value : $this->status,
            'dedup_group_id' => $this->dedup_group_id,
            'is_primary' => (bool) $this->is_primary,
            'low_confidence' => (bool) $this->low_confidence,
            'linked_case_id' => $this->linked_case_id,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
