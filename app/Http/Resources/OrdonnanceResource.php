<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Ordonnance */
class OrdonnanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'medecin_id' => $this->medecin_id,
            'rendezvous_id' => $this->rendezvous_id,
            'titre' => $this->titre,
            'contenu' => $this->contenu,
            'date_prescription' => optional($this->date_prescription)->toDateString(),
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient?->id,
                'nom' => $this->patient?->nom,
                'prenom' => $this->patient?->prenom,
            ]),
            'medecin' => $this->whenLoaded('medecin', fn () => [
                'id' => $this->medecin?->id,
                'nom' => $this->medecin?->name,
            ]),
            'rendezvous' => $this->whenLoaded('rendezvous', fn () => [
                'id' => $this->rendezvous?->id,
                'date_debut' => optional($this->rendezvous?->date_debut)->toDateTimeString(),
                'statut' => $this->rendezvous?->statut,
            ]),
        ];
    }
}
