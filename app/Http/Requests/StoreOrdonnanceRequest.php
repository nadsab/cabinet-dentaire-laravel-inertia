<?php

namespace App\Http\Requests;

use App\Models\Ordonnance;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrdonnanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Ordonnance::class);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'rendezvous_id' => ['nullable', 'exists:rendezvous,id'],
            'titre' => ['nullable', 'string', 'max:255'],
            'contenu' => ['required', 'string'],
        ];
    }
}
