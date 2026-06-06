<?php

namespace Tests\Feature;

use App\Mail\RendezvousMail;
use App\Models\NotificationSms;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use App\Services\CabinetPlanningService;
use App\Services\RendezvousNotificationContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmsNotificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_booking_does_not_notify_patient_before_payment(): void
    {
        Mail::fake();

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $bookableDate = now()->next('Monday')->setTime(10, 0);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => $bookableDate->toDateTimeString(),
                'motif' => 'Controle annuel',
            ])
            ->assertRedirect('/rendezvous');

        $rendezvous = Rendezvous::query()->latest('id')->first();

        $this->assertNotNull($rendezvous);
        $this->assertSame('DEMANDE', $rendezvous->statut);
        $this->assertSame('NON_PAYE', $rendezvous->paiement_statut);

        $this->assertDatabaseMissing('notifications_sms', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'type_notification' => 'NOUVELLE_DEMANDE',
        ]);

        Mail::assertNothingSent();
    }

    public function test_confirmation_creates_sms_and_email_notification_for_patient(): void
    {
        Mail::fake();
        Storage::fake('local');

        app(CabinetPlanningService::class)->updateSettings([
            'nom_cabinet' => 'Cabinet Sourire',
            'logo_cabinet' => '/storage/logo-cabinet.png',
            'email_cabinet' => 'contact@cabinet.test',
        ]);

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addDays(2),
            'date_fin' => now()->addDays(2)->addMinutes(30),
            'statut' => 'DEMANDE',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
        ]);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->put("/dashboard/secretaire/rendezvous/{$rendezvous->id}/statut", [
                'statut' => 'CONFIRME',
            ])
            ->assertRedirect('/dashboard/secretaire');

        $this->assertDatabaseHas('notifications_sms', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'telephone_destinataire' => '0611111111',
            'type_notification' => 'CONFIRMATION_RDV',
        ]);

        Mail::assertSent(RendezvousMail::class, function (RendezvousMail $mail) use ($patient) {
            return $mail->hasTo($patient->email)
                && $mail->notification['event'] === 'CONFIRMATION_RDV'
                && $mail->cabinet['nom'] === 'Cabinet Sourire'
                && $mail->cabinet['logo'] === '/storage/logo-cabinet.png'
                && $mail->cabinet['logo_url'] === url('/storage/logo-cabinet.png');
        });
    }

    public function test_patient_email_template_uses_configured_cabinet_identity(): void
    {
        Storage::fake('local');

        app(CabinetPlanningService::class)->updateSettings([
            'nom_cabinet' => 'Cabinet Sourire',
            'slogan_cabinet' => 'Soins dentaires premium',
            'logo_cabinet' => '/storage/logo-cabinet.png',
            'email_cabinet' => 'contact@cabinet.test',
            'telephone_cabinet' => '0612345678',
            'adresse_cabinet' => '12 Avenue Centrale',
        ]);

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addDays(2),
            'date_fin' => now()->addDays(2)->addMinutes(30),
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
            'motif' => 'Controle annuel',
        ]);

        $rendezvous->load(['patient', 'medecin']);

        $notification = app(RendezvousNotificationContentService::class)
            ->build($rendezvous, 'CONFIRMATION_RDV');
        $cabinet = app(CabinetPlanningService::class)->mailIdentityPayload();

        $html = (new RendezvousMail($rendezvous, $notification, $cabinet))->render();

        $this->assertStringContainsString('Cabinet Sourire', $html);
        $this->assertStringContainsString('Soins dentaires premium', $html);
        $this->assertStringContainsString(url('/storage/logo-cabinet.png'), $html);
        $this->assertStringContainsString('contact@cabinet.test', $html);
        $this->assertStringContainsString('0612345678', $html);
        $this->assertStringContainsString('12 Avenue Centrale', $html);
    }

    public function test_confirmed_cancellation_creates_sms_and_email_notification(): void
    {
        Mail::fake();

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addDays(3),
            'date_fin' => now()->addDays(3)->addMinutes(30),
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'montant_acompte' => 120,
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
        ]);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->delete("/rendezvous/{$rendezvous->id}")
            ->assertRedirect('/rendezvous');

        $this->assertDatabaseHas('notifications_sms', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'type_notification' => 'ANNULATION_RDV',
        ]);

        $rendezvous->refresh();
        $this->assertSame(120.0, (float) $rendezvous->montant_acompte_rembourse);
        $this->assertSame('EN_ATTENTE', $rendezvous->reprogrammation_statut);

        Mail::assertSent(RendezvousMail::class, function (RendezvousMail $mail) use ($patient) {
            return $mail->hasTo($patient->email)
                && $mail->notification['event'] === 'ANNULATION_RDV'
                && $mail->notification['refund'] === '120.00 DH'
                && $mail->notification['reprogramming_deadline'] !== null;
        });
    }

    public function test_pending_unpaid_cancellation_does_not_notify_patient(): void
    {
        Mail::fake();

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
            ->from('/rendezvous')
            ->delete("/rendezvous/{$rendezvous->id}")
            ->assertRedirect('/rendezvous');

        $this->assertDatabaseMissing('notifications_sms', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'type_notification' => 'ANNULATION_RDV',
        ]);

        Mail::assertNothingSent();
    }

    public function test_upcoming_reminders_are_sent_by_automatic_command_only(): void
    {
        Mail::fake();

        $patient = $this->createPatient();
        $medecin = $this->createMedecin();

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addHours(12),
            'date_fin' => now()->addHours(12)->addMinutes(30),
            'statut' => 'CONFIRME',
            'paiement_statut' => 'PAYE',
            'presence_statut' => 'PREVU',
            'reduction_appliquee' => 0,
        ]);

        $this->artisan('rendezvous:sms-rappels')
            ->assertExitCode(0);

        $this->assertDatabaseHas('notifications_sms', [
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'type_notification' => 'RAPPEL_RDV',
        ]);

        $this->artisan('rendezvous:sms-rappels')
            ->assertExitCode(0);

        $this->assertSame(
            1,
            NotificationSms::query()->where('type_notification', 'RAPPEL_RDV')->count()
        );

        Mail::assertSent(RendezvousMail::class, function (RendezvousMail $mail) use ($patient) {
            return $mail->hasTo($patient->email)
                && $mail->notification['event'] === 'RAPPEL_RDV';
        });

        Mail::assertSent(RendezvousMail::class, 1);
    }

    public function test_secretary_manual_reminder_route_is_not_registered(): void
    {
        $secretaire = $this->createSecretaire();

        $this->actingAs($secretaire)
            ->post('/dashboard/secretaire/notifications/rappels')
            ->assertNotFound();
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
