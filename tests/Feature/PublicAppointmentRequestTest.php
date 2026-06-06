<?php

namespace Tests\Feature;

use App\Mail\RendezvousMail;
use App\Models\ConfigurationCabinet;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicAppointmentRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_patient_can_request_appointment_without_user_account(): void
    {
        Mail::fake();
        $this->storeCabinetSettings();
        $medecin = $this->createMedecin();
        $start = now()->next('Monday')->setTime(10, 0);

        $this->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous', [
                'nom' => 'Benali',
                'prenom' => 'Sara',
                'email' => 'sara.patient@example.com',
                'telephone' => '0600000000',
                'date_debut' => $start->toDateTimeString(),
                'motif' => 'Controle dentaire',
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHas('public_pending_payment_rendezvous_id')
            ->assertSessionHasNoErrors();

        $patient = Patient::query()->where('email', 'sara.patient@example.com')->first();

        $this->assertNotNull($patient);
        $this->assertDatabaseHas('rendezvous', [
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
            'montant_acompte' => 120,
            'presence_statut' => 'PREVU',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'sara.patient@example.com',
        ]);

        Mail::assertNothingSent();
    }

    public function test_blocked_patient_cannot_request_public_appointment(): void
    {
        $this->storeCabinetSettings();
        $this->createMedecin();
        Patient::query()->create([
            'nom' => 'Blocked',
            'prenom' => 'Patient',
            'email' => 'blocked.patient@example.com',
            'telephone' => '0600000001',
            'est_bloque' => true,
            'nombre_absences' => 2,
        ]);

        $this->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous', [
                'nom' => 'Blocked',
                'prenom' => 'Patient',
                'email' => 'blocked.patient@example.com',
                'telephone' => '0600000001',
                'date_debut' => now()->next('Monday')->setTime(10, 0)->toDateTimeString(),
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHasErrors('email');
    }

    public function test_public_demo_payment_confirms_pending_appointment(): void
    {
        Mail::fake();
        $this->storeCabinetSettings();
        $this->createMedecin();
        $start = now()->next('Monday')->setTime(10, 0);

        $this->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous', [
                'nom' => 'Benali',
                'prenom' => 'Sara',
                'email' => 'sara.patient@example.com',
                'telephone' => '0600000000',
                'date_debut' => $start->toDateTimeString(),
                'motif' => 'Controle dentaire',
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHas('public_pending_payment_rendezvous_id');

        $rendezvous = Rendezvous::query()->latest('id')->firstOrFail();
        Mail::assertNothingSent();

        $this->withSession(['public_pending_payment_rendezvous_id' => $rendezvous->id])
            ->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous/paiement-demo', [
                'titulaire' => 'Sara Benali',
                'numero_carte' => '4242 4242 4242 4242',
                'expiration' => '12/30',
                'cvc' => '123',
            ])
            ->assertRedirect('/')
            ->assertSessionMissing('public_pending_payment_rendezvous_id')
            ->assertSessionHasNoErrors();

        $rendezvous->refresh();

        $this->assertSame('CONFIRME', $rendezvous->statut);
        $this->assertSame('PAYE', $rendezvous->paiement_statut);
        $this->assertSame('SIMULATION', $rendezvous->mode_paiement);
        $this->assertNotNull($rendezvous->date_paiement);
        $this->assertArrayNotHasKey('numero_carte', $rendezvous->getAttributes());
        $this->assertArrayNotHasKey('cvc', $rendezvous->getAttributes());

        Mail::assertSent(RendezvousMail::class, fn (RendezvousMail $mail) => $mail->notification['event'] === 'CONFIRMATION_RDV');
    }

    public function test_pending_public_payment_is_exposed_to_inertia_page(): void
    {
        $this->storeCabinetSettings();
        $patient = Patient::query()->create([
            'nom' => 'Benali',
            'prenom' => 'Sara',
            'email' => 'sara.patient@example.com',
            'telephone' => '0600000000',
        ]);
        $medecin = $this->createMedecin();
        $rendezvous = Rendezvous::query()->create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->next('Monday')->setTime(10, 0),
            'date_fin' => now()->next('Monday')->setTime(10, 30),
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
            'montant_acompte' => 120,
            'mode_paiement' => 'SIMULATION',
            'presence_statut' => 'PREVU',
        ]);

        $this->withSession(['public_pending_payment_rendezvous_id' => $rendezvous->id])
            ->get('/demande-rendez-vous')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/AppointmentRequest')
                ->where('pendingPayment.id', $rendezvous->id)
                ->where('pendingPayment.montant_acompte', 120)
                ->missing('pendingPayment.patient')
                ->missing('pendingPayment.date_label')
                ->missing('pendingPayment.medecin')
            );
    }

    public function test_public_appointment_page_exposes_patient_rules_before_booking(): void
    {
        $this->storeCabinetSettings([
            'montant_acompte' => 150,
            'delai_annulation_heures' => 36,
            'delai_reponse_reprogrammation_jours' => 4,
            'seuil_absences_blocage' => 3,
            'reduction_fidelite_activee' => true,
            'seuil_visites_reduction_fidelite' => 5,
            'valeur_reduction_fidelite' => 15,
        ]);
        $this->createMedecin();

        $this->get('/demande-rendez-vous')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/AppointmentRequest')
                ->where('availability.meta.montant_acompte', 150)
                ->where('availability.meta.paiement_obligatoire', true)
                ->where('availability.meta.delai_annulation_heures', 36)
                ->where('availability.meta.delai_reponse_reprogrammation_jours', 4)
                ->where('availability.meta.seuil_absences_blocage', 3)
                ->where('availability.meta.reduction_fidelite_activee', true)
                ->where('availability.meta.seuil_visites_reduction_fidelite', 5)
                ->where('availability.meta.valeur_reduction_fidelite', 15)
            );
    }

    public function test_public_appointment_page_hides_passed_today_slots_by_default(): void
    {
        Carbon::setTestNow('2026-05-15 15:00:00');
        $this->storeCabinetSettings();
        $this->createMedecin();

        $this->get('/demande-rendez-vous')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/AppointmentRequest')
                ->where('availability.meta.window_start', '2026-05-15')
                ->where('availability.days.0.date', '2026-05-15')
                ->where('availability.days.0.available_count', 6)
            );

        Carbon::setTestNow();
    }

    public function test_patient_can_request_appointment_for_later_today_inside_public_booking_window(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-05-15 14:45:00');
        $this->storeCabinetSettings();
        $this->createMedecin();

        $this->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous', [
                'nom' => 'Benali',
                'prenom' => 'Sara',
                'email' => 'sara.today@example.com',
                'telephone' => '0600000000',
                'date_debut' => '2026-05-15 15:00:00',
                'motif' => 'Controle dentaire',
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rendezvous', [
            'statut' => 'DEMANDE',
            'paiement_statut' => 'NON_PAYE',
        ]);

        Carbon::setTestNow();
    }

    public function test_patient_cannot_request_passed_slot_for_today(): void
    {
        Carbon::setTestNow('2026-05-15 15:00:00');
        $this->storeCabinetSettings();
        $this->createMedecin();

        $this->from('/demande-rendez-vous')
            ->post('/demande-rendez-vous', [
                'nom' => 'Benali',
                'prenom' => 'Sara',
                'email' => 'sara.past@example.com',
                'telephone' => '0600000000',
                'date_debut' => '2026-05-15 12:00:00',
                'motif' => 'Controle dentaire',
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHasErrors('date_debut');

        Carbon::setTestNow();
    }

    public function test_public_demo_payment_validates_card_fields(): void
    {
        Mail::fake();
        $this->storeCabinetSettings();
        $this->createMedecin();
        $patient = Patient::query()->create([
            'nom' => 'Benali',
            'prenom' => 'Sara',
            'email' => 'sara.patient@example.com',
            'telephone' => '0600000000',
        ]);
        $rendezvous = Rendezvous::query()->create([
            'patient_id' => $patient->id,
            'medecin_id' => User::query()->where('role', 'MEDECIN')->value('id'),
            'date_debut' => now()->next('Monday')->setTime(10, 0),
            'date_fin' => now()->next('Monday')->setTime(10, 30),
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
                'numero_carte' => 'abc',
                'expiration' => '99/99',
                'cvc' => '1',
            ])
            ->assertRedirect('/demande-rendez-vous')
            ->assertSessionHasErrors(['titulaire', 'numero_carte', 'expiration', 'cvc']);

        $this->assertSame('NON_PAYE', $rendezvous->refresh()->paiement_statut);
    }

    private function createMedecin(): User
    {
        return User::query()->create([
            'name' => 'Docteur Karim',
            'email' => 'medecin@example.com',
            'mot_de_passe_securise' => bcrypt('password'),
            'role' => 'MEDECIN',
        ]);
    }

    private function storeCabinetSettings(array $overrides = []): void
    {
        $configuration = ConfigurationCabinet::query()->firstOrNew();
        $configuration->configuration = [
            'montant_acompte' => 120,
            'paiement_obligatoire' => true,
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'gestion_urgences_activee' => false,
            ...$overrides,
        ];
        $configuration->date_modification = now();
        $configuration->save();
    }
}
