<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Avis */
class AvisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'rendezvous_id' => $this->rendezvous_id,
            'note' => $this->note,
            'commentaire' => $this->commentaire,
            'statut' => $this->statut,
            'motif_moderation' => $this->motif_moderation,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient?->id,
                'nom' => $this->patient?->nom,
                'prenom' => $this->patient?->prenom,
            ]),
            'rendezvous' => $this->whenLoaded('rendezvous', fn () => [
                'id' => $this->rendezvous?->id,
                'date_debut' => optional($this->rendezvous?->date_debut)->toDateTimeString(),
                'statut' => $this->rendezvous?->statut,
            ]),
        ];
    }
}
