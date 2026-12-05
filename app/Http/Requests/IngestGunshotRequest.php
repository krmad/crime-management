<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class IngestGunshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'detected_at' => ['required', 'date'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'audio_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('detected_at')) {
                    return;
                }

                $detectedAt = Carbon::parse((string) $this->input('detected_at'))->utc();
                $now = now()->utc();
                $maxAgeSeconds = max(1, (int) config('gunshot.max_ingest_age_seconds'));

                if ($detectedAt->greaterThan($now)) {
                    $validator->errors()->add('detected_at', __('The detection time cannot be in the future.'));

                    return;
                }

                if ($detectedAt->lessThan($now->copy()->subSeconds($maxAgeSeconds))) {
                    $validator->errors()->add('detected_at', __('The detection time is older than the allowed ingestion window.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'detected_at' => 'detection time',
            'audio_url' => 'audio URL',
        ];
    }
}
