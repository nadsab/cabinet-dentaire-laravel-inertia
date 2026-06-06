<?php

namespace App\Http\Requests;

use App\Models\Avis;
use Illuminate\Foundation\Http\FormRequest;

class ModerateAvisRequest extends FormRequest
{
    public function authorize(): bool
    {
        $avis = $this->route('avis');

        return $avis instanceof Avis && (bool) $this->user()?->can('moderate', $avis);
    }

    public function rules(): array
    {
        return [
            'statut' => ['required', 'in:VALIDE,REFUSE'],
            'motif_moderation' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
