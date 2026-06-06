<?php

namespace App\Http\Requests;

use App\Models\PatientAccessToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'identifier' => trim((string) $this->input('identifier')),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([
                PatientAccessToken::TYPE_APPOINTMENTS,
                PatientAccessToken::TYPE_CARE_HISTORY,
            ])],
            'identifier' => ['required', 'string', 'max:255'],
            'date_naissance' => ['nullable', 'date'],
        ];
    }
}
