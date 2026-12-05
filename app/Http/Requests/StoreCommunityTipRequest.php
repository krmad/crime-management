<?php

namespace App\Http\Requests;

use App\AreaNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommunityTipRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'area_key' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $location = $this->input('location');
        $contact = $this->input('contact');

        $this->merge([
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'location' => is_string($location) ? trim($location) : $location,
            'contact' => is_string($contact) && trim($contact) !== '' ? trim($contact) : null,
            'area_key' => AreaNormalizer::normalize(is_string($location) ? $location : null),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'description' => 'tip description',
            'location' => 'location',
            'contact' => 'optional contact',
            'website' => 'website',
        ];
    }
}
