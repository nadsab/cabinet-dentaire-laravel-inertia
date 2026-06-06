<?php

namespace Tests\Feature;

use App\Mail\RendezvousMail;
use App\Models\ConfigurationCabinet;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CabinetArchitectureWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_paid_deposit_is_stored_on_appointment_and_confirms_it(): void
    {
        Mail::fake();

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $this->storeCabinetSettings([
            'montant_acompte' => 150,
            'paiement_obligatoire' => true,
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'gestion_urgences_activee' => false,
        ]);

        $rendezvous = $this->createAppointment($patient, $medecin, now()->addWeek()->next('Monday')->setTime(10, 0), [
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
        ]);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->put("/rendezvous/{$rendezvous->id}/paiement", [
                'statut_paiement' => 'PAYE',
                'mode_paiement' => 'SIMULATION',
            ])
            ->assertRedirect('/rendezvous');

        $rendezvous->refresh();

        $this->assertSame('CONFIRME', $rendezvous->statut);
        $this->assertDatabaseHas('rendezvous', [
            'id' => $rendezvous->id,
            'montant_acompte' => 150,
            'paiement_statut' => 'PAYE',
            'mode_paiement' => 'SIMULATION',
        ]);

        Mail::assertSent(RendezvousMail::class, fn (RendezvousMail $mail) => $mail->notification['event'] === 'CONFIRMATION_RDV');
    }

    public function test_absence_blocking_threshold_comes_from_cabinet_settings(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();

        $this->storeCabinetSettings([
            'seuil_absences_blocage' => 3,
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'gestion_urgences_activee' => false,
        ]);

        $appointments = collect([1, 2, 3])->map(
            fn (int $day) => $this->createAppointment($patient, $medecin, now()->addDays($day), [
                'statut' => 'CONFIRME',
                'paiement_statut' => 'PAYE',
            ])
        );

        foreach ($appointments->take(2) as $appointment) {
            $this->actingAs($medecin)
                ->from('/rendezvous')
                ->put("/rendezvous/{$appointment->id}/presence", [
                    'presence_statut' => 'ABSENT',
                ])
                ->assertRedirect('/rendezvous');
        }

        $patient->refresh();
        $this->assertSame(2, $patient->nombre_absences);
        $this->assertFalse($patient->est_bloque);

        $this->actingAs($medecin)
            ->from('/rendezvous')
            ->put("/rendezvous/{$appointments->last()->id}/presence", [
                'presence_statut' => 'ABSENT',
            ])
            ->assertRedirect('/rendezvous');

        $patient->refresh();
        $this->assertSame(3, $patient->nombre_absences);
        $this->assertTrue($patient->est_bloque);
    }

    public function test_staff_cancellation_creates_reprogramming_request_and_patient_chooses_date_or_refuses(): void
    {
        Mail::fake();

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $this->storeCabinetSettings([
            'valeur_reduction_compensation' => 15,
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'delai_annulation_heures' => 0,
            'delai_reponse_reprogrammation_jours' => 4,
            'gestion_urgences_activee' => false,
        ]);

        $rendezvous = $this->createAppointment($patient, $medecin, now()->next('Monday')->setTime(10, 0), [
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'montant_acompte' => 150,
        ]);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->delete("/dashboard/secretaire/rendezvous/{$rendezvous->id}")
            ->assertRedirect('/dashboard/secretaire')
            ->assertSessionHasNoErrors();

        $rendezvous->refresh();
        $this->assertSame(15.0, (float) $rendezvous->reduction_appliquee);
        $this->assertSame(150.0, (float) $rendezvous->montant_acompte_rembourse);
        $this->assertSame('SIMULATION', $rendezvous->mode_remboursement_acompte);
        $this->assertNotNull($rendezvous->date_remboursement_acompte);

        $this->assertSame('EN_ATTENTE', $rendezvous->reprogrammation_statut);
        $this->assertNull($rendezvous->reprogrammation_date_heure_choisie);
        $this->assertSame(now()->addDays(4)->toDateString(), $rendezvous->reprogrammation_date_limite_reponse->toDateString());

        $chosenDate = now()->addWeek()->next('Tuesday')->setTime(10, 0);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->put("/dashboard/secretaire/rendezvous/{$rendezvous->id}/reprogrammation", [
                'statut_proposition' => 'ACCEPTEE',
                'date_heure_choisie' => $chosenDate->toDateTimeString(),
            ])
            ->assertRedirect('/dashboard/secretaire');

        $rendezvous->refresh();

        $this->assertSame('ACCEPTEE', $rendezvous->reprogrammation_statut);
        $this->assertTrue($rendezvous->reprogrammation_date_heure_choisie->equalTo($chosenDate));
        $this->assertSame('CONFIRME', $rendezvous->statut);
        $this->assertTrue($chosenDate->equalTo($rendezvous->date_debut));

        $secondRendezvous = $this->createAppointment($patient, $medecin, now()->next('Thursday')->setTime(10, 0), [
            'statut' => 'ANNULE',
            'paiement_statut' => 'PAYE',
            'reduction_appliquee' => 15,
            'reprogrammation_statut' => 'EN_ATTENTE',
            'reprogrammation_date_limite_reponse' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->put("/dashboard/secretaire/rendezvous/{$secondRendezvous->id}/reprogrammation", [
                'statut_proposition' => 'REFUSEE',
            ])
            ->assertRedirect('/dashboard/secretaire');

        $secondRendezvous->refresh();

        $this->assertSame('REFUSEE', $secondRendezvous->reprogrammation_statut);
        $this->assertSame('ANNULE', $secondRendezvous->statut);
    }

    private function createPatient(): Patient
    {
        return Patient::create([
            'nom' => 'Test',
            'prenom' => 'Patient',
            'telephone' => '0611111111',
            'email' => 'patient@example.com',
        ]);
    }

    private function createMedecin(): User
    {
        return User::create([
            'name' => 'Docteur Test',
            'email' => 'medecin@example.com',
            'mot_de_passe_securise' => bcrypt('password'),
            'role' => 'MEDECIN',
        ]);
    }

    private function createSecretaire(): User
    {
        return User::create([
            'name' => 'Secretaire',
            'email' => 'secretaire@example.com',
            'mot_de_passe_securise' => bcrypt('password'),
            'role' => 'SECRETAIRE',
        ]);
    }

    private function createAppointment(Patient $patient, User $medecin, $start, array $overrides = []): Rendezvous
    {
        return Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => $start,
            'date_fin' => (clone $start)->addMinutes(30),
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
            ...$overrides,
        ]);
    }

    private function storeCabinetSettings(array $settings): void
    {
        $configuration = ConfigurationCabinet::query()->firstOrNew();
        $configuration->configuration = $settings;
        $configuration->date_modification = now();
        $configuration->save();
    }
}
