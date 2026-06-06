<?php

namespace Tests\Feature;

use App\Models\HistoriqueSoin;
use App\Models\NotificationSms;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\PatientAccessToken;
use App\Models\Rendezvous;
use App\Models\User;
use App\Services\CabinetPlanningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientPublicAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_request_temporary_link_and_view_only_own_appointments(): void
    {
        Storage::fake('local');
        app(CabinetPlanningService::class)->updateSettings([
            'nom_cabinet' => 'Cabinet Sourire',
        ]);

        $patient = $this->createPatient();
        $otherPatient = $this->createPatient('other@example.com');
        $medecin = $this->createMedecin();

        $ownAppointment = $this->createAppointment($patient, $medecin, now()->addDays(2)->setTime(10, 0));
        $this->createAppointment($otherPatient, $medecin, now()->addDays(3)->setTime(11, 0));

        $this->post('/espace-patient', [
            'type' => PatientAccessToken::TYPE_APPOINTMENTS,
            'identifier' => $patient->email,
            'date_naissance' => '1990-01-01',
        ])
            ->assertRedirect()
            ->assertSessionHas('patient_access_link');

        $link = session('patient_access_link');

        $this->get($link)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/PatientAppointments')
                ->where('appointments.0.id', $ownAppointment->id)
                ->has('appointments', 1)
            );

        $this->assertDatabaseHas('notifications_sms', [
            'patient_id' => $patient->id,
            'type_notification' => 'ACCES_RDV_PATIENT',
        ]);

        $this->assertStringContainsString(
            'Cabinet Sourire',
            NotificationSms::query()
                ->where('patient_id', $patient->id)
                ->where('type_notification', 'ACCES_RDV_PATIENT')
                ->firstOrFail()
                ->contenu
        );
    }

    public function test_patient_can_view_care_history_and_download_prescription_with_dedicated_token(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $appointment = $this->createAppointment($patient, $medecin, now()->subDay()->setTime(10, 0), [
            'presence_statut' => 'PRESENT',
        ]);
        HistoriqueSoin::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'rendezvous_id' => $appointment->id,
            'numero_dent' => 12,
            'titre' => 'Detartrage',
            'categorie_soin' => 'SOIN',
            'description' => 'Soin realise.',
            'date_soin' => today(),
        ]);
        $ordonnance = Ordonnance::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'rendezvous_id' => $appointment->id,
            'titre' => 'Ordonnance test',
            'contenu' => 'Traitement test',
            'date_prescription' => today(),
        ]);

        $this->post('/espace-patient', [
            'type' => PatientAccessToken::TYPE_CARE_HISTORY,
            'identifier' => $patient->telephone,
            'date_naissance' => '1990-01-01',
        ])->assertSessionHas('patient_access_link');

        $accessLink = session('patient_access_link');
        $accessPath = parse_url($accessLink, PHP_URL_PATH);
        $accessToken = basename($accessPath);

        $this->get($accessLink)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/PatientCareHistory')
                ->has('histories', 1)
                ->where('prescriptions.0.id', $ordonnance->id)
            );

        $this->post("/espace-patient/{$accessToken}/ordonnances/{$ordonnance->id}/lien")
            ->assertRedirect()
            ->assertSessionHas('patient_download_link');

        $this->get(session('patient_download_link'))->assertOk();
    }

    public function test_review_link_is_created_after_presence_and_patient_can_submit_review(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();
        $appointment = $this->createAppointment($patient, $medecin, now()->subHour(), [
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PREVU',
        ]);

        $this->actingAs($secretaire)
            ->put("/dashboard/secretaire/rendezvous/{$appointment->id}/presence", [
                'presence_statut' => 'PRESENT',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('patient_access_tokens', [
            'patient_id' => $patient->id,
            'type' => PatientAccessToken::TYPE_REVIEW,
            'related_id' => $appointment->id,
        ]);

        $sms = NotificationSms::query()
            ->where('patient_id', $patient->id)
            ->where('type_notification', 'LIEN_AVIS_PATIENT')
            ->firstOrFail();

        preg_match('/https?:\/\/\S+/', $sms->contenu, $matches);
        $reviewLink = $matches[0];

        $this->get($reviewLink)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/PatientReview')
                ->where('appointment.id', $appointment->id)
            );

        $this->post(parse_url($reviewLink, PHP_URL_PATH), [
            'note' => 5,
            'commentaire' => 'Tres bonne prise en charge.',
        ])
            ->assertRedirect('/espace-patient');

        $this->assertDatabaseHas('avis', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $appointment->id,
            'statut' => 'EN_ATTENTE',
        ]);
    }

    private function createPatient(string $email = 'patient@example.com'): Patient
    {
        return Patient::create([
            'nom' => 'Patient',
            'prenom' => 'Test',
            'date_naissance' => '1990-01-01',
            'telephone' => '0600000000',
            'email' => $email,
            'adresse' => 'Casablanca',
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
            'name' => 'Secretaire Test',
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
            'date_fin' => $start->copy()->addMinutes(30),
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PREVU',
            'montant_acompte' => 120,
            'mode_paiement' => 'SIMULATION',
            ...$overrides,
        ]);
    }
}
