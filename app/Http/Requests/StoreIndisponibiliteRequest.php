<?php

namespace App\Http\Requests;

use App\Models\Indisponibilite;
use Illuminate\Foundation\Http\FormRequest;

class StoreIndisponibiliteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Indisponibilite::class);
    }

    public function rules(): array
    {
        return [
            'medecin_id' => ['nullable', 'exists:users,id'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after:date_debut'],
            'raison' => ['required', 'string', 'max:255'],
        ];
    }
}
