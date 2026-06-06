<?php

namespace App\Http\Requests;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient && (bool) $this->user()?->can('update', $patient);
    }

    public function rules(): array
    {
        /** @var Patient $patient */
        $patient = $this->route('patient');
        $rules = [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'date_naissance' => ['nullable', 'date'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', Rule::unique('patients', 'email')->ignore($patient?->id)],
            'adresse' => ['nullable', 'string', 'max:255'],
            'nombre_absences' => ['sometimes', 'integer', 'min:0'],
        ];

        if ($this->user()?->role === 'MEDECIN') {
            $rules['est_bloque'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }
}
