<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\HistoriqueSoin */
class HistoriqueSoinResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'medecin_id' => $this->medecin_id,
            'dent_id' => $this->dent_id,
            'numero_dent' => $this->numero_dent,
            'rendezvous_id' => $this->rendezvous_id,
            'titre' => $this->titre,
            'categorie_soin' => $this->categorie_soin,
            'description' => $this->description,
            'date_soin' => optional($this->date_soin)->toDateString(),
            'montant' => (float) $this->montant,
            'reduction_appliquee' => (float) $this->reduction_appliquee,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient?->id,
                'nom' => $this->patient?->nom,
                'prenom' => $this->patient?->prenom,
            ]),
            'medecin' => $this->whenLoaded('medecin', fn () => [
                'id' => $this->medecin?->id,
                'nom' => $this->medecin?->name,
                'email' => $this->medecin?->email,
            ]),
            'dent' => $this->whenLoaded('dent', fn () => [
                'id' => $this->dent?->id,
                'numero' => $this->dent?->numero,
                'etat_actuel' => $this->dent?->etat_actuel,
            ]),
            'rendezvous' => $this->whenLoaded('rendezvous', fn () => [
                'id' => $this->rendezvous?->id,
                'date_debut' => optional($this->rendezvous?->date_debut)->toDateTimeString(),
                'statut' => $this->rendezvous?->statut,
            ]),
        ];
    }
}
