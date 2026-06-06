<?php

namespace Tests\Feature;

use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrdonnancePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretaire_can_download_prescription_pdf_for_patient_file(): void
    {
        $secretaire = $this->createSecretaire();
        $patient = $this->createPatient('patient@example.com');
        $medecin = $this->createMedecin();
        $ordonnance = $this->createOrdonnance($patient, $medecin);

        $response = $this->actingAs($secretaire)
            ->get("/ordonnances/{$ordonnance->id}/pdf?download=1");

        $response->assertOk();

        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_medecin_can_open_prescription_pdf_for_printing(): void
    {
        $medecin = $this->createMedecin();
        $patient = $this->createPatient('patient@example.com');
        $ordonnance = $this->createOrdonnance($patient, $medecin);

        $response = $this->actingAs($medecin)
            ->get("/ordonnances/{$ordonnance->id}/pdf");

        $response->assertOk();

        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    private function createPatient(string $email): Patient
    {
        return Patient::create([
            'nom' => 'Patient',
            'prenom' => 'Test',
            'email' => $email,
            'telephone' => '0611111111',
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

    private function createOrdonnance(Patient $patient, User $medecin): Ordonnance
    {
        return Ordonnance::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'titre' => 'Traitement douleur',
            'contenu' => "Paracetamol 500mg - 1 comprime matin et soir\nBain de bouche antiseptique pendant 5 jours",
            'date_prescription' => today(),
        ]);
    }
}
