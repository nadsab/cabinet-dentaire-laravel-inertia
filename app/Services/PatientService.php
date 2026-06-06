<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service du dossier patient.
 *
 * Il gere les operations CRUD patient et construit le dossier complet utilise
 * par le medecin et le secretariat : RDV, soins, ordonnances, dents,
 * avis, blocage simplifie et progression de fidelite.
 */
class PatientService
{
    public function __construct(
        private readonly CabinetPlanningService $planningService,
    ) {}

    /**
     * Liste simple des dossiers patients visibles par le staff.
     * Les droits d'acces sont deja verifies par les controllers/FormRequest.
     */
    public function listVisibleTo(): Collection
    {
        return Patient::query()
            ->orderBy('nom')
            ->orderBy('prenom')
            ->withCount([
                'rendezvous as visites_realisees' => fn ($query) => $query->where('presence_statut', 'PRESENT'),
            ])
            ->get();
    }

    public function create(array $data): Patient
    {
        return Patient::query()->create($data);
    }

    public function update(Patient $patient, array $data): Patient
    {
        $patient->fill($data);
        $patient->save();

        return $patient->refresh();
    }

    public function delete(Patient $patient): void
    {
        $patient->delete();
    }

    /**
     * Charge le dossier complet pour les ecrans medecin / staff et l'API.
     */
    public function buildDossier(Patient $patient): array
    {
        $patient->load([
            'rendezvous' => fn ($query) => $query
                ->with(['medecin', 'avis'])
                ->orderByDesc('date_debut'),
            'historiquesSoins' => fn ($query) => $query->with(['medecin', 'dent'])->orderByDesc('date_soin'),
            'dents' => fn ($query) => $query->with(['historiquesSoins' => fn ($historyQuery) => $historyQuery->orderByDesc('date_soin')])->orderBy('numero'),
            'ordonnances' => fn ($query) => $query->with('medecin')->orderByDesc('date_prescription'),
            'avis' => fn ($query) => $query->orderByDesc('created_at'),
        ]);

        $visitesRealisees = $patient->rendezvous->where('presence_statut', 'PRESENT')->count();
        $fidelityThreshold = $this->planningService->fidelityVisitThreshold();
        $fidelityRate = $this->fidelityRate($visitesRealisees);

        return [
            'patient' => $patient,
            'resume' => [
                'visites_realisees' => $visitesRealisees,
                'reduction_fidelite' => $fidelityRate,
                'reduction_fidelite_activee' => $this->planningService->fidelityReductionEnabled(),
                'seuil_visites_reduction_fidelite' => $fidelityThreshold,
                'valeur_reduction_fidelite' => $this->planningService->fidelityReductionRate(),
                'visites_restantes_reduction_fidelite' => max(0, $fidelityThreshold - $visitesRealisees),
                'eligible_reduction_fidelite' => $fidelityRate > 0,
                'valeur_reduction_compensation' => $this->planningService->compensationReductionRate(),
                'est_bloque' => $patient->est_bloque,
                'nombre_absences' => $patient->nombre_absences,
                'motif_blocage' => $patient->motif_blocage,
                'date_blocage' => optional($patient->date_blocage)->toDateTimeString(),
            ],
        ];
    }

    public function fidelityRateFor(Patient $patient): float
    {
        $visitesRealisees = $patient->rendezvous()
            ->where('presence_statut', 'PRESENT')
            ->count();

        return $this->fidelityRate($visitesRealisees);
    }

    public function unblock(Patient $patient, User $actor): Patient
    {
        if ($actor->role !== 'MEDECIN') {
            abort(403);
        }

        $patient->forceFill([
            'est_bloque' => false,
            'date_deblocage' => now(),
            'debloque_par_user_id' => $actor->id,
        ])->save();

        return $patient->refresh();
    }

    /**
     * Calcule la reduction fidelite a partir des parametres cabinet.
     * Aucun taux n'est code en dur dans le service.
     */
    private function fidelityRate(int $visitesRealisees): float
    {
        if (! $this->planningService->fidelityReductionEnabled()) {
            return 0;
        }

        if ($visitesRealisees < $this->planningService->fidelityVisitThreshold()) {
            return 0;
        }

        return $this->planningService->fidelityReductionRate();
    }
}
