<?php

namespace App\Http\Requests;

use App\Models\Rendezvous;
use Illuminate\Foundation\Http\FormRequest;

class StoreRendezvousRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Rendezvous::class);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'medecin_id' => ['nullable', 'exists:users,id'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after:date_debut'],
            'motif' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
