<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Indisponibilite */
class IndisponibiliteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medecin_id' => $this->medecin_id,
            'date_debut' => optional($this->date_debut)->toDateTimeString(),
            'date_fin' => optional($this->date_fin)->toDateTimeString(),
            'raison' => $this->raison,
            'medecin' => $this->whenLoaded('medecin', fn () => [
                'id' => $this->medecin?->id,
                'nom' => $this->medecin?->name,
            ]),
        ];
    }
}
