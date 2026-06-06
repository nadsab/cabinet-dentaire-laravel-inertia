<?php

namespace App\Http\Requests;

use App\Models\HistoriqueSoin;
use Illuminate\Foundation\Http\FormRequest;

class StoreHistoriqueSoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', HistoriqueSoin::class);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'rendezvous_id' => ['nullable', 'exists:rendezvous,id'],
            'numero_dent' => ['required', 'integer', 'min:1', 'max:32'],
            'titre' => ['required', 'string', 'max:255'],
            'categorie_soin' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'montant' => ['nullable', 'numeric', 'min:0'],
            'reduction_appliquee' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
