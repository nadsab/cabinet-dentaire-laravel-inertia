<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\NotificationSms */
class NotificationSmsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'rendezvous_id' => $this->rendezvous_id,
            'telephone_destinataire' => $this->telephone_destinataire,
            'type_notification' => $this->type_notification,
            'contenu' => $this->contenu,
            'statut_envoi' => $this->statut_envoi,
            'envoye_le' => optional($this->envoye_le)->toDateTimeString(),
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
