<?php

namespace App\Http\Requests;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOdontogrammeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient && $this->user()?->role === 'MEDECIN';
    }

    public function rules(): array
    {
        return [
            'schema_dentaire' => ['required', 'array'],
        ];
    }
}
