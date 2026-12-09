<?php

namespace App\Http\Requests;

use App\AreaNormalizer;
use App\Models\GunshotSensor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGunshotSensorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', GunshotSensor::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'area' => is_string($this->input('area')) ? trim($this->input('area')) : $this->input('area'),
        ]);
    }

    /**
     * @return array{name: string, area_key: string, latitude: float, longitude: float}
     */
    public function sensorAttributes(): array
    {
        $validated = $this->validated();

        return [
            'name' => $validated['name'],
            'area_key' => AreaNormalizer::normalize($validated['area']) ?? $validated['area'],
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ];
    }
}
