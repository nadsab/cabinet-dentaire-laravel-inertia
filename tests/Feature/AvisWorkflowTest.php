<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvisWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_record_review_only_after_completed_consultation(): void
    {
        $secretaire = $this->createSecretaire();
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->subDay(),
            'date_fin' => now()->subDay()->addMinutes(30),
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PRESENT',
            'reduction_appliquee' => 0,
        ]);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->post('/dashboard/secretaire/avis', [
                'patient_id' => $patient->id,
                'rendezvous_id' => $rendezvous->id,
                'note' => 5,
                'commentaire' => 'Tres bonne prise en charge.',
            ])
            ->assertRedirect('/dashboard/secretaire');

        $this->assertDatabaseHas('avis', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'statut' => 'EN_ATTENTE',
            'note' => 5,
        ]);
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
}
