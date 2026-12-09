<?php

namespace App\Http\Requests;

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GunshotAlertHistoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', GunshotAlert::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sensor_id' => ['nullable', 'integer', 'exists:gunshot_sensors,id'],
            'area' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(GunshotAlertStatus::class)],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'area' => is_string($this->input('area')) ? trim($this->input('area')) : $this->input('area'),
        ]);
    }
}
