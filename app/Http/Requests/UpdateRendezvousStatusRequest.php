<?php

namespace App\Http\Requests;

use App\Models\Rendezvous;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRendezvousStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rendezvous = $this->route('rendezvous');

        return $rendezvous instanceof Rendezvous && (bool) $this->user()?->can('updateStatus', $rendezvous);
    }

    public function rules(): array
    {
        return [
            'statut' => ['required', 'in:CONFIRME,ANNULE'],
        ];
    }
}
