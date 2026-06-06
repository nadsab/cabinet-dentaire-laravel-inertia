<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Dent;
use App\Models\HistoriqueSoin;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use Carbon\Carbon;

/**
 * Service du suivi medical.
 *
 * Il isole les operations reservees au medecin : enregistrer un soin, creer
 * une ordonnance, consulter le dossier et mettre a jour les dents.
 */
class MedicalService
{
    public function __construct(
        private readonly PatientAccessService $patientAccessService,
    ) {}

    /**
     * Ajouter un soin au dossier medical du patient.
     *
     * Le service cree la dent si elle n'existe pas encore, rattache le soin au
     * medecin connecte et garde la date du jour comme date clinique.
     */
    public function createHistory(User $actor, array $data): HistoriqueSoin
    {
        $this->ensurePatientIsActive((int) $data['patient_id']);
        $this->ensureRendezvousMatchesPatient($data['patient_id'], $data['rendezvous_id'] ?? null);
        $dent = Dent::query()->firstOrCreate(
            [
                'patient_id' => $data['patient_id'],
                'numero' => $data['numero_dent'],
            ],
            ['etat_actuel' => 'A_SURVEILLER'],
        );

        $historique = HistoriqueSoin::query()->create([
            ...$data,
            'medecin_id' => $this->medecinIdForActor($actor),
            'dent_id' => $dent->id,
            'date_soin' => Carbon::today(),
            'montant' => $data['montant'] ?? 0,
            'reduction_appliquee' => $data['reduction_appliquee'] ?? 0,
        ]);

        $dent->update(['etat_actuel' => $data['categorie_soin'] ?? 'TRAITEE']);

        return $historique->load(['patient', 'medecin', 'dent', 'rendezvous']);
    }

    /**
     * Creer une ordonnance liee au patient et, si disponible, a son rendez-vous.
     */
    public function createPrescription(User $actor, array $data): Ordonnance
    {
        $this->ensurePatientIsActive((int) $data['patient_id']);
        $this->ensureRendezvousMatchesPatient($data['patient_id'], $data['rendezvous_id'] ?? null);

        $ordonnance = Ordonnance::query()->create([
            ...$data,
            'medecin_id' => $this->medecinIdForActor($actor),
            'date_prescription' => Carbon::today(),
        ]);

        $ordonnance->load(['patient', 'medecin', 'rendezvous']);
        $this->patientAccessService->issuePrescriptionLink($ordonnance);

        return $ordonnance;
    }

    public function getOdontogram(Patient $patient): array
    {
        $schema = $this->defaultOdontogram();

        $patient->dents()
            ->get(['numero', 'etat_actuel'])
            ->each(function (Dent $dent) use (&$schema) {
                $schema[(string) $dent->numero] = $dent->etat_actuel ?: 'SAIN';
            });

        return $schema;
    }

    public function updateOdontogram(User $actor, Patient $patient, array $schemaDentaire): array
    {
        $this->medecinIdForActor($actor);
        $this->ensurePatientIsActive($patient);

        foreach ($schemaDentaire as $numero => $etat) {
            $toothNumber = (int) $numero;

            if ($toothNumber < 1 || $toothNumber > 32) {
                continue;
            }

            Dent::query()->updateOrCreate(
                [
                    'patient_id' => $patient->id,
                    'numero' => $toothNumber,
                ],
                ['etat_actuel' => $etat ?: 'SAIN'],
            );
        }

        return $this->getOdontogram($patient->refresh());
    }

    private function medecinIdForActor(User $actor): int
    {
        if ($actor->role !== 'MEDECIN') {
            throw new BusinessRuleException(
                __('messages.common.doctor_missing'),
                422,
                ['medecin_id' => [__('messages.common.doctor_missing')]],
            );
        }

        return (int) $actor->id;
    }

    private function ensureRendezvousMatchesPatient(int $patientId, ?int $rendezvousId): void
    {
        if (! $rendezvousId) {
            return;
        }

        $rendezvous = Rendezvous::query()->findOrFail($rendezvousId);

        if ((int) $rendezvous->patient_id !== $patientId) {
            throw new BusinessRuleException(
                __('messages.medical.appointment_mismatch'),
                422,
                ['rendezvous_id' => [__('messages.medical.appointment_mismatch')]],
            );
        }
    }

    private function ensurePatientIsActive(int|Patient $patient): void
    {
        $patientModel = $patient instanceof Patient
            ? $patient
            : Patient::query()->findOrFail($patient);

        if (! $patientModel->est_bloque) {
            return;
        }

        throw new BusinessRuleException(
            __('messages.appointments.blocked_patient'),
            422,
            ['patient_id' => [__('messages.appointments.blocked_patient')]],
        );
    }

    private function defaultOdontogram(): array
    {
        $schema = [];

        foreach (range(1, 32) as $tooth) {
            $schema[(string) $tooth] = 'SAIN';
        }

        return $schema;
    }
}
