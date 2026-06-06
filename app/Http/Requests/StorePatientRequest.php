<?php

namespace App\Http\Requests;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Patient::class);
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'date_naissance' => ['nullable', 'date'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', Rule::unique('patients', 'email')],
            'adresse' => ['nullable', 'string', 'max:255'],
            'est_bloque' => ['sometimes', 'boolean'],
            'nombre_absences' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
