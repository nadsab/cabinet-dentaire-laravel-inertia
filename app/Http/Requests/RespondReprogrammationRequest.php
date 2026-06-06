<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RespondReprogrammationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'statut_proposition' => ['required', 'in:ACCEPTEE,REFUSEE'],
            'date_heure_choisie' => ['required_if:statut_proposition,ACCEPTEE', 'nullable', 'date'],
        ];
    }
}
