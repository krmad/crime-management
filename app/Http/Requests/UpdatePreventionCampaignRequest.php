<?php

namespace App\Http\Requests;

use App\AreaNormalizer;
use App\Enums\CampaignStatus;
use App\Models\PreventionCampaign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreventionCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        $campaign = $this->route('campaign');

        return $campaign instanceof PreventionCampaign && $this->user()?->can('update', $campaign) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'area' => ['required', 'string', 'max:255'],
            'area_key' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $area = $this->input('area');

        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'area' => is_string($area) ? trim($area) : $area,
            'area_key' => AreaNormalizer::normalize(is_string($area) ? $area : null),
        ]);
    }
}
