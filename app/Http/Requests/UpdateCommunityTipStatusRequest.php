<?php

namespace App\Http\Requests;

use App\Enums\TipStatus;
use App\Models\CommunityTip;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommunityTipStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tip = $this->route('communityTip');

        return $tip instanceof CommunityTip && $this->user()?->can('updateStatus', $tip) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TipStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
