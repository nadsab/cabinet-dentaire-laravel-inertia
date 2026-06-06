<?php

namespace App\Http\Requests;

use App\Services\CabinetPlanningService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanningSettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('logo_cabinet_file') && ! $this->hasFile('logo_cabinet_file')) {
            $logoFile = $this->input('logo_cabinet_file');

            if (in_array($logoFile, [null, '', 'null', 'undefined'], true)) {
                $this->request->remove('logo_cabinet_file');
            }
        }

        $normalized = [];

        foreach ([
            'gestion_urgences_activee',
            'paiement_obligatoire',
            'reduction_fidelite_activee',
        ] as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = $this->input($field);

            if (is_string($value)) {
                $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $normalized[$field] = $parsed ?? $value;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['MEDECIN', 'SECRETAIRE'], true);
    }

    public function rules(): array
    {
        /** @var CabinetPlanningService $planningService */
        $planningService = app(CabinetPlanningService::class);
        $availableProfileKeys = collect($planningService->availableProfiles())->pluck('key')->all();

        return [
            'active_profile' => ['required', Rule::in($availableProfileKeys)],
            'duree_creneau_minutes' => ['required', 'integer', Rule::in([15, 20, 30, 45, 60])],
            'delai_reservation_jours' => ['required_without:echelle_reservation_jours', 'integer', 'min:1', 'max:30'],
            'echelle_reservation_jours' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'gestion_urgences_activee' => ['required', 'boolean'],
            'montant_acompte' => ['sometimes', 'numeric', 'min:0', 'max:999999.99'],
            'paiement_obligatoire' => ['sometimes', 'boolean'],
            'delai_annulation_heures' => ['sometimes', 'integer', 'min:0', 'max:720'],
            'delai_reponse_reprogrammation_jours' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'seuil_absences_blocage' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'valeur_reduction_compensation' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'reduction_fidelite_activee' => ['sometimes', 'boolean'],
            'seuil_visites_reduction_fidelite' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'valeur_reduction_fidelite' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'nom_cabinet' => ['nullable', 'string', 'max:120'],
            'slogan_cabinet' => ['nullable', 'string', 'max:180'],
            'logo_cabinet' => ['nullable', 'string', 'max:500'],
            'logo_cabinet_file' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:1024',
                'dimensions:min_width=64,min_height=64,max_width=1600,max_height=1600',
            ],
            'email_cabinet' => ['nullable', 'email', 'max:255'],
            'telephone_cabinet' => ['nullable', 'string', 'max:40'],
            'adresse_cabinet' => ['nullable', 'string', 'max:255'],
        ];
    }
}
