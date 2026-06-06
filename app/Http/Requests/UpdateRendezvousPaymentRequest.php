<?php

namespace App\Http\Requests;

use App\Models\Rendezvous;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRendezvousPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rendezvous = $this->route('rendezvous');

        return $rendezvous instanceof Rendezvous && (bool) $this->user()?->can('updatePayment', $rendezvous);
    }

    public function rules(): array
    {
        return [
            'paiement_statut' => ['nullable', 'in:NON_PAYE,PAYE'],
            'statut_paiement' => ['nullable', 'in:NON_PAYE,PAYE'],
            'montant_acompte' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'mode_paiement' => ['nullable', 'string', 'max:50'],
        ];
    }
}
