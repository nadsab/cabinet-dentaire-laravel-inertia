<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Rendezvous */
class RendezvousResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $appointmentStatus = $this->statut;

        if ($appointmentStatus === 'REFUSE') {
            $appointmentStatus = $this->paiement_statut === 'PAYE' ? 'CONFIRME' : 'ANNULE';
        }

        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'medecin_id' => $this->medecin_id,
            'date_debut' => optional($this->date_debut)->toDateTimeString(),
            'date_fin' => optional($this->date_fin)->toDateTimeString(),
            'statut' => $appointmentStatus,
            'paiement_statut' => $this->paiement_statut,
            'statut_paiement' => $this->statut_paiement,
            'montant_acompte' => (float) $this->montant_acompte,
            'date_paiement' => optional($this->date_paiement)->toDateTimeString(),
            'mode_paiement' => $this->mode_paiement,
            'montant_acompte_rembourse' => (float) $this->montant_acompte_rembourse,
            'date_remboursement_acompte' => optional($this->date_remboursement_acompte)->toDateTimeString(),
            'mode_remboursement_acompte' => $this->mode_remboursement_acompte,
            'presence_statut' => $this->presence_statut,
            'statut_presence' => $this->statut_presence,
            'reduction_appliquee' => (float) $this->reduction_appliquee,
            'motif' => $this->motif,
            'paiement' => [
                'montant_acompte' => (float) $this->montant_acompte,
                'statut_paiement' => $this->paiement_statut,
                'date_paiement' => optional($this->date_paiement)->toDateTimeString(),
                'mode_paiement' => $this->mode_paiement,
                'montant_acompte_rembourse' => (float) $this->montant_acompte_rembourse,
                'date_remboursement_acompte' => optional($this->date_remboursement_acompte)->toDateTimeString(),
                'mode_remboursement_acompte' => $this->mode_remboursement_acompte,
            ],
            'reprogrammation_statut' => $this->reprogrammation_statut,
            'reprogrammation_date_limite_reponse' => optional($this->reprogrammation_date_limite_reponse)->toDateString(),
            'reprogrammation_date_heure_choisie' => optional($this->reprogrammation_date_heure_choisie)->toDateTimeString(),
            'reprogrammation' => $this->reprogrammation_statut ? [
                'statut' => $this->reprogrammation_statut,
                'date_limite_reponse' => optional($this->reprogrammation_date_limite_reponse)->toDateString(),
                'date_heure_choisie' => optional($this->reprogrammation_date_heure_choisie)->toDateTimeString(),
            ] : null,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient?->id,
                'nom' => $this->patient?->nom,
                'prenom' => $this->patient?->prenom,
                'email' => $this->patient?->email,
                'telephone' => $this->patient?->telephone,
                'est_bloque' => (bool) $this->patient?->est_bloque,
            ]),
            'medecin' => $this->whenLoaded('medecin', fn () => [
                'id' => $this->medecin?->id,
                'nom' => $this->medecin?->name,
                'email' => $this->medecin?->email,
                'role' => $this->medecin?->role,
            ]),
            'avis' => $this->whenLoaded('avis', fn () => $this->avis ? [
                'id' => $this->avis->id,
                'note' => $this->avis->note,
                'commentaire' => $this->avis->commentaire,
                'statut' => $this->avis->statut,
            ] : null),
        ];
    }
}
