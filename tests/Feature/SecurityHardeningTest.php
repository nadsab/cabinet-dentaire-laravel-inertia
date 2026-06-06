<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\PatientAccessToken;
use App\Models\Rendezvous;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_patient_access_pages_are_not_cached(): void
    {
        $patient = $this->createPatient();
        $plainToken = 'patient-access-token';

        PatientAccessToken::query()->create([
            'patient_id' => $patient->id,
            'token_hash' => hash('sha256', $plainToken),
            'type' => PatientAccessToken::TYPE_APPOINTMENTS,
            'expires_at' => now()->addMinutes(30),
        ]);

        $response = $this->get("/espace-patient/{$plainToken}");

        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control', ''));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
    }

    public function test_demo_payment_card_fields_are_never_flashed_back_to_session(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $rendezvous = Rendezvous::query()->create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addDay()->setTime(10, 0),
            'date_fin' => now()->addDay()->setTime(10, 30),
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
            'montant_acompte' => 120,
            'mode_paiement' => 'SIMULATION',
            'presence_statut' => 'PREVU',
        ]);

        $this->withSession(['public_pending_payment_rendezvous_id' => $rendezvous->id])
            ->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous/paiement-demo', [
                'titulaire' => '',
                'numero_carte' => '4242 4242 4242 4242',
                'expiration' => '12/30',
                'cvc' => '123',
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHasErrors('titulaire');

        $oldInput = session()->getOldInput();

        $this->assertArrayNotHasKey('numero_carte', $oldInput);
        $this->assertArrayNotHasKey('expiration', $oldInput);
        $this->assertArrayNotHasKey('cvc', $oldInput);
    }

    public function test_password_reset_request_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->post('/forgot-password', [
            'email' => 'unknown@example.com',
        ])
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    private function createPatient(): Patient
    {
        return Patient::query()->create([
            'nom' => 'Patient',
            'prenom' => 'Test',
            'date_naissance' => '1990-01-01',
            'telephone' => '0600000000',
            'email' => 'patient@example.com',
            'adresse' => 'Casablanca',
        ]);
    }

    private function createMedecin(): User
    {
        return User::query()->create([
            'name' => 'Docteur Test',
            'email' => 'medecin@example.com',
            'mot_de_passe_securise' => Hash::make('password'),
            'role' => 'MEDECIN',
        ]);
    }
}
