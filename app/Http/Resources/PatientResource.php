<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Patient */
class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'date_naissance' => optional($this->date_naissance)->toDateString(),
            'telephone' => $this->telephone,
            'email' => $this->email,
            'adresse' => $this->adresse,
            'est_bloque' => (bool) $this->est_bloque,
            'nombre_absences' => (int) $this->nombre_absences,
            'motif_blocage' => $this->motif_blocage,
            'source_blocage' => $this->source_blocage,
            'date_blocage' => optional($this->date_blocage)->toDateTimeString(),
            'date_deblocage' => optional($this->date_deblocage)->toDateTimeString(),
            'debloque_par_user_id' => $this->debloque_par_user_id,
            'visites_realisees' => isset($this->visites_realisees) ? (int) $this->visites_realisees : null,
        ];
    }
}
