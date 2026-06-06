<?php

namespace App\Http\Requests;

use App\Models\Rendezvous;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRendezvousPresenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rendezvous = $this->route('rendezvous');

        return $rendezvous instanceof Rendezvous && (bool) $this->user()?->can('updatePresence', $rendezvous);
    }

    public function rules(): array
    {
        return [
            'presence_statut' => ['nullable', 'in:PREVU,PRESENT,ABSENT'],
            'statut_presence' => ['nullable', 'in:PREVU,PRESENT,ABSENT'],
        ];
    }
}
