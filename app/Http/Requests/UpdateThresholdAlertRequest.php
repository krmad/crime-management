<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateThresholdAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('acknowledge-threshold-alerts') ?? false;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [];
    }
}
