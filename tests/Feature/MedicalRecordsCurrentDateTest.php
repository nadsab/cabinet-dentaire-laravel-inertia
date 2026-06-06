<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MedicalRecordsCurrentDateTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_historique_soin_store_uses_current_date_and_tooth_number(): void
    {
        Carbon::setTestNow('2026-04-19 10:30:00');

        $medecin = $this->createMedecin();
        $patient = $this->createPatient();

        $this->actingAs($medecin)
            ->from('/dashboard/medecin')
            ->post('/dashboard/medecin/historiques-soins', [
                'patient_id' => $patient->id,
                'numero_dent' => 12,
                'titre' => 'Detartrage',
                'categorie_soin' => 'Soin preventif',
                'description' => 'Detartrage complet.',
                'montant' => 250,
            ])
            ->assertRedirect('/dashboard/medecin');

        $this->assertDatabaseHas('dents', [
            'patient_id' => $patient->id,
            'numero' => 12,
            'etat_actuel' => 'Soin preventif',
        ]);

        $this->assertDatabaseHas('historiques_soins', [
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'numero_dent' => 12,
            'titre' => 'Detartrage',
            'date_soin' => '2026-04-19',
        ]);
    }

    public function test_ordonnance_store_uses_current_date(): void
    {
        Carbon::setTestNow('2026-04-19 10:30:00');

        $medecin = $this->createMedecin();
        $patient = $this->createPatient();

        $this->actingAs($medecin)
            ->from('/dashboard/medecin')
            ->post('/dashboard/medecin/ordonnances', [
                'patient_id' => $patient->id,
                'titre' => 'Prescription post-soin',
                'contenu' => 'Paracetamol 500 mg pendant 3 jours.',
                'date_prescription' => '2026-01-01',
            ])
            ->assertRedirect('/dashboard/medecin');

        $this->assertDatabaseHas('ordonnances', [
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'titre' => 'Prescription post-soin',
            'date_prescription' => '2026-04-19',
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

    private function createPatient(): Patient
    {
        return Patient::create([
            'nom' => 'Test',
            'prenom' => 'Patient',
            'email' => 'patient@example.com',
        ]);
    }
}
