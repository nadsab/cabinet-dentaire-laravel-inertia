<?php

namespace Tests\Feature;

use App\Models\ConfigurationCabinet;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RendezvousWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_secretaire_cannot_confirm_unpaid_rendezvous(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addDays(3),
            'date_fin' => now()->addDays(3)->addMinutes(30),
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
        ]);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->put("/dashboard/secretaire/rendezvous/{$rendezvous->id}/statut", [
                'statut' => 'CONFIRME',
            ])
            ->assertRedirect('/dashboard/secretaire')
            ->assertSessionHasErrors('statut');
    }

    public function test_two_absences_block_a_patient_and_doctor_can_unblock(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $first = $this->createConfirmedAppointment($patient, $medecin, now()->addDays(1));
        $second = $this->createConfirmedAppointment($patient, $medecin, now()->addDays(2));

        foreach ([$first, $second] as $appointment) {
            $this->actingAs($secretaire)
                ->from('/dashboard/secretaire')
                ->put("/dashboard/secretaire/rendezvous/{$appointment->id}/presence", [
                    'presence_statut' => 'ABSENT',
                ])
                ->assertRedirect('/dashboard/secretaire');
        }

        $patient->refresh();

        $this->assertSame(2, $patient->nombre_absences);
        $this->assertTrue($patient->est_bloque);
        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'est_bloque' => true,
            'source_blocage' => 'SYSTEME',
        ]);

        $this->actingAs($medecin)
            ->from('/dashboard/medecin')
            ->put("/dashboard/medecin/patients/{$patient->id}/deblocage")
            ->assertRedirect('/dashboard/medecin');

        $patient->refresh();

        $this->assertFalse($patient->est_bloque);
        $this->assertSame($medecin->id, $patient->debloque_par_user_id);
        $this->assertNotNull($patient->date_deblocage);
    }

    public function test_secretary_cannot_book_beyond_thirty_days(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => now()->addDays(31)->setTime(10, 0)->toDateTimeString(),
            ])
            ->assertRedirect('/rendezvous')
            ->assertSessionHasErrors('date_debut');
    }

    public function test_secretary_cannot_book_on_wednesday_afternoon(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $nextWednesdayAfternoon = now()->next('Wednesday')->setTime(14, 0);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => $nextWednesdayAfternoon->toDateTimeString(),
            ])
            ->assertRedirect('/rendezvous')
            ->assertSessionHasErrors('date_debut');
    }

    public function test_secretary_cannot_book_on_sunday(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $nextSundayMorning = now()->next('Sunday')->setTime(10, 0);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => $nextSundayMorning->toDateTimeString(),
            ])
            ->assertRedirect('/rendezvous')
            ->assertSessionHasErrors('date_debut');
    }

    public function test_continuous_profile_allows_booking_during_lunch_break(): void
    {
        $this->storeCabinetSettings(['active_profile' => 'continuous']);

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $nextMondayAfternoon = now()->next('Monday')->setTime(14, 0);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => $nextMondayAfternoon->toDateTimeString(),
            ])
            ->assertRedirect('/rendezvous');

        $this->assertDatabaseHas('rendezvous', [
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'statut' => 'DEMANDE',
        ]);
    }

    public function test_ramadan_profile_blocks_booking_after_fifteen_hours(): void
    {
        $this->storeCabinetSettings(['active_profile' => 'ramadan']);

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $nextTuesdayLate = now()->next('Tuesday')->setTime(16, 0);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => $nextTuesdayLate->toDateTimeString(),
            ])
            ->assertRedirect('/rendezvous')
            ->assertSessionHasErrors('date_debut');
    }

    private function createPatient(): Patient
    {
        return Patient::create([
            'nom' => 'Test',
            'prenom' => 'Patient',
            'email' => 'patient@example.com',
        ]);
    }

    private function createMedecin(): User
    {
        return User::create([
            'name' => 'Docteur Karim',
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

    private function createConfirmedAppointment(Patient $patient, User $medecin, $start): Rendezvous
    {
        return Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => $start,
            'date_fin' => (clone $start)->addMinutes(30),
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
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
