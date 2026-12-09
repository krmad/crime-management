<?php

namespace App\Http\Requests;

use App\AreaNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePreventionThresholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-thresholds') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'area' => ['required', 'string', 'max:255'],
            'area_key' => ['required', 'string', 'max:255', Rule::unique('prevention_thresholds', 'area_key')],
            'window_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'incident_count' => ['required', 'integer', 'min:1', 'max:10000'],
            'cooldown_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $area = $this->input('area');

        $this->merge([
            'area' => is_string($area) ? trim($area) : $area,
            'area_key' => AreaNormalizer::normalize(is_string($area) ? $area : null),
        ]);
    }
}
