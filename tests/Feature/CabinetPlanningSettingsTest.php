<?php

namespace Tests\Feature;

use App\Models\ConfigurationCabinet;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use App\Services\CabinetPlanningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CabinetPlanningSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_secretaire_can_update_planning_settings_and_staff_booking_uses_them(): void
    {
        $secretaire = $this->createSecretaire();
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->put('/dashboard/secretaire/planning', $this->planningPayload([
                'active_profile' => 'continuous',
                'gestion_urgences_activee' => true,
            ]))
            ->assertRedirect('/dashboard/secretaire');

        $this->assertSame('continuous', $this->storedCabinetSettings()['active_profile']);
        $this->assertSame(30, $this->storedCabinetSettings()['duree_creneau_minutes']);
        $this->assertSame(30, $this->storedCabinetSettings()['echelle_reservation_jours']);
        $this->assertSame(30, $this->storedCabinetSettings()['delai_reservation_jours']);
        $this->assertTrue($this->storedCabinetSettings()['gestion_urgences_activee']);
        $this->assertSame('Cabinet Sourire', $this->storedCabinetSettings()['nom_cabinet']);
        $this->assertSame('Votre sourire suivi', $this->storedCabinetSettings()['slogan_cabinet']);
        $this->assertSame('/storage/logo-cabinet.png', $this->storedCabinetSettings()['logo_cabinet']);
        $this->assertSame('contact@cabinet.test', $this->storedCabinetSettings()['email_cabinet']);
        $this->assertSame('05 22 11 22 33', $this->storedCabinetSettings()['telephone_cabinet']);
        $this->assertSame('Avenue Hassan II, Casablanca', $this->storedCabinetSettings()['adresse_cabinet']);

        $nextMondayAtLunch = now()->next('Monday')->setTime(14, 0);

        $this->actingAs($secretaire)
            ->from('/rendezvous')
            ->post('/rendezvous', [
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => $nextMondayAtLunch->toDateTimeString(),
            ])
            ->assertRedirect('/rendezvous');

        $this->assertDatabaseHas('rendezvous', [
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'statut' => 'DEMANDE',
        ]);
    }

    public function test_guest_cannot_update_planning_settings(): void
    {
        $settingsCount = ConfigurationCabinet::query()->count();

        $this->put('/dashboard/secretaire/planning', $this->planningPayload([
            'active_profile' => 'ramadan',
            'gestion_urgences_activee' => false,
        ]))
            ->assertRedirect('/login');

        $this->assertDatabaseCount('configuration_cabinets', $settingsCount);
    }

    public function test_medecin_can_update_compensation_reduction_from_web_workspace(): void
    {
        $medecin = $this->createMedecin();

        $response = $this->actingAs($medecin)
            ->from('/dashboard/medecin')
            ->put('/dashboard/medecin/planning', $this->planningPayload([
                'active_profile' => 'ramadan',
                'duree_creneau_minutes' => 45,
                'montant_acompte' => 100,
                'delai_annulation_heures' => 24,
                'seuil_absences_blocage' => 2,
                'valeur_reduction_compensation' => 12.5,
                'seuil_visites_reduction_fidelite' => 4,
                'valeur_reduction_fidelite' => 8.5,
            ]));

        $response->assertRedirect('/dashboard/medecin');

        $settings = $this->storedCabinetSettings();

        $this->assertSame('ramadan', $settings['active_profile']);
        $this->assertSame(45, $settings['duree_creneau_minutes']);
        $this->assertSame(100.0, (float) $settings['montant_acompte']);
        $this->assertTrue($settings['paiement_obligatoire']);
        $this->assertSame(30, $settings['echelle_reservation_jours']);
        $this->assertSame(24, $settings['delai_annulation_heures']);
        $this->assertSame(3, $settings['delai_reponse_reprogrammation_jours']);
        $this->assertSame(2, $settings['seuil_absences_blocage']);
        $this->assertSame(12.5, $settings['valeur_reduction_compensation']);
        $this->assertTrue($settings['reduction_fidelite_activee']);
        $this->assertSame(4, $settings['seuil_visites_reduction_fidelite']);
        $this->assertSame(8.5, $settings['valeur_reduction_fidelite']);
        $this->assertSame('Cabinet Sourire', $settings['nom_cabinet']);
        $this->assertSame('Votre sourire suivi', $settings['slogan_cabinet']);
        $this->assertSame('/storage/logo-cabinet.png', $settings['logo_cabinet']);
        $this->assertSame('contact@cabinet.test', $settings['email_cabinet']);
        $this->assertSame('05 22 11 22 33', $settings['telephone_cabinet']);
        $this->assertSame('Avenue Hassan II, Casablanca', $settings['adresse_cabinet']);
    }

    public function test_staff_can_upload_cabinet_logo_image(): void
    {
        Storage::fake('public');
        $medecin = $this->createMedecin();
        $logo = UploadedFile::fake()->createWithContent(
            'logo-cabinet.png',
            $this->pngImageContent(256, 256)
        );

        $this->actingAs($medecin)
            ->from('/dashboard/medecin')
            ->post('/dashboard/medecin/planning', [
                ...$this->planningPayload(['logo_cabinet' => '']),
                'logo_cabinet_file' => $logo,
                '_method' => 'put',
            ])
            ->assertRedirect('/dashboard/medecin');

        $settings = $this->storedCabinetSettings();

        $this->assertStringStartsWith('/storage/logos/', $settings['logo_cabinet']);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $settings['logo_cabinet']));
    }

    public function test_planning_profile_can_be_changed_from_dashboard_multipart_form(): void
    {
        $secretaire = $this->createSecretaire();

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->post('/dashboard/secretaire/planning', [
                ...$this->planningPayload([
                    'active_profile' => 'ramadan',
                    'gestion_urgences_activee' => 'false',
                    'paiement_obligatoire' => 'true',
                    'reduction_fidelite_activee' => 'false',
                ]),
                'logo_cabinet_file' => 'null',
                '_method' => 'put',
            ])
            ->assertRedirect('/dashboard/secretaire')
            ->assertSessionHasNoErrors();

        $settings = $this->storedCabinetSettings();

        $this->assertSame('ramadan', $settings['active_profile']);
        $this->assertFalse($settings['gestion_urgences_activee']);
        $this->assertTrue($settings['paiement_obligatoire']);
        $this->assertFalse($settings['reduction_fidelite_activee']);

        $this->actingAs($secretaire)
            ->get('/dashboard/secretaire')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('planningSettings.current.active_profile', 'ramadan')
            );
    }

    public function test_all_planning_settings_are_saved_and_exposed_after_dashboard_submit(): void
    {
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $payload = $this->planningPayload([
            'active_profile' => 'ramadan',
            'duree_creneau_minutes' => 45,
            'delai_reservation_jours' => 21,
            'gestion_urgences_activee' => 'true',
            'montant_acompte' => 175.75,
            'paiement_obligatoire' => 'false',
            'delai_annulation_heures' => 48,
            'delai_reponse_reprogrammation_jours' => 6,
            'seuil_absences_blocage' => 5,
            'valeur_reduction_compensation' => 9.5,
            'reduction_fidelite_activee' => 'false',
            'seuil_visites_reduction_fidelite' => 7,
            'valeur_reduction_fidelite' => 14.25,
            'nom_cabinet' => 'Clinique Dentaire QA',
            'slogan_cabinet' => 'Controle qualite du planning',
            'logo_cabinet' => '/storage/logos/qa-logo.png',
            'email_cabinet' => 'qa@cabinet.test',
            'telephone_cabinet' => '05 22 99 88 77',
            'adresse_cabinet' => '12 Rue Test, Casablanca',
        ]);

        $this->actingAs($secretaire)
            ->from('/dashboard/secretaire')
            ->post('/dashboard/secretaire/planning', [
                ...$payload,
                '_method' => 'put',
            ])
            ->assertRedirect('/dashboard/secretaire')
            ->assertSessionHasNoErrors();

        $settings = $this->storedCabinetSettings();

        $this->assertSame('ramadan', $settings['active_profile']);
        $this->assertSame(45, $settings['duree_creneau_minutes']);
        $this->assertSame(21, $settings['echelle_reservation_jours']);
        $this->assertSame(21, $settings['delai_reservation_jours']);
        $this->assertTrue($settings['gestion_urgences_activee']);
        $this->assertSame(175.75, (float) $settings['montant_acompte']);
        $this->assertFalse($settings['paiement_obligatoire']);
        $this->assertSame(48, $settings['delai_annulation_heures']);
        $this->assertSame(6, $settings['delai_reponse_reprogrammation_jours']);
        $this->assertSame(5, $settings['seuil_absences_blocage']);
        $this->assertSame(9.5, (float) $settings['valeur_reduction_compensation']);
        $this->assertFalse($settings['reduction_fidelite_activee']);
        $this->assertSame(7, $settings['seuil_visites_reduction_fidelite']);
        $this->assertSame(14.25, (float) $settings['valeur_reduction_fidelite']);
        $this->assertSame('Clinique Dentaire QA', $settings['nom_cabinet']);
        $this->assertSame('Controle qualite du planning', $settings['slogan_cabinet']);
        $this->assertSame('/storage/logos/qa-logo.png', $settings['logo_cabinet']);
        $this->assertSame('qa@cabinet.test', $settings['email_cabinet']);
        $this->assertSame('05 22 99 88 77', $settings['telephone_cabinet']);
        $this->assertSame('12 Rue Test, Casablanca', $settings['adresse_cabinet']);

        $this->actingAs($secretaire)
            ->get('/dashboard/secretaire')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $this->assertPlanningSettingsPayload($page));

        $this->actingAs($medecin)
            ->get('/dashboard/medecin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $this->assertPlanningSettingsPayload($page));
    }

    public function test_fidelity_reduction_uses_cabinet_settings_when_appointment_is_confirmed(): void
    {
        $patient = $this->createPatient();
        $medecin = $this->createMedecin();
        $secretaire = $this->createSecretaire();

        $this->storeCabinetSettings([
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'gestion_urgences_activee' => false,
            'reduction_fidelite_activee' => true,
            'seuil_visites_reduction_fidelite' => 2,
            'valeur_reduction_fidelite' => 12.5,
        ]);

        foreach ([3, 2] as $daysAgo) {
            Rendezvous::create([
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_debut' => now()->subDays($daysAgo)->setTime(10, 0),
                'date_fin' => now()->subDays($daysAgo)->setTime(10, 30),
                'statut' => 'CONFIRME',
                'paiement_statut' => 'PAYE',
                'presence_statut' => 'PRESENT',
                'reduction_appliquee' => 0,
            ]);
        }

        $rendezvous = Rendezvous::create([
            'patient_id' => $patient->id,
            'medecin_id' => $medecin->id,
            'date_debut' => now()->addDays(3)->setTime(10, 0),
            'date_fin' => now()->addDays(3)->setTime(10, 30),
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

        $rendezvous->refresh();

        $this->assertSame(12.5, (float) $rendezvous->reduction_appliquee);
    }

    public function test_medecin_workspace_exposes_fidelity_progress_for_selected_patient(): void
    {
        $medecin = $this->createMedecin();
        $patient = $this->createPatient();

        $this->storeCabinetSettings([
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'gestion_urgences_activee' => false,
            'reduction_fidelite_activee' => true,
            'seuil_visites_reduction_fidelite' => 4,
            'valeur_reduction_fidelite' => 15,
            'valeur_reduction_compensation' => 20,
        ]);

        $this->actingAs($medecin)
            ->get("/dashboard/medecin?patient={$patient->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Medecin')
                ->where('dossier.resume.reduction_fidelite_activee', true)
                ->where('dossier.resume.eligible_reduction_fidelite', false)
                ->where('dossier.resume.seuil_visites_reduction_fidelite', 4)
                ->where('dossier.resume.valeur_reduction_fidelite', 15)
                ->where('dossier.resume.visites_restantes_reduction_fidelite', 4)
                ->where('dossier.resume.valeur_reduction_compensation', 20)
            );
    }

    public function test_configuration_cabinet_casts_json_settings_and_modification_date(): void
    {
        $configuration = ConfigurationCabinet::create([
            'configuration' => [
                'active_profile' => 'ramadan',
                'paiement_obligatoire' => true,
            ],
            'date_modification' => now(),
        ])->refresh();

        $this->assertIsArray($configuration->configuration);
        $this->assertSame('ramadan', $configuration->configuration['active_profile']);
        $this->assertTrue($configuration->configuration['paiement_obligatoire']);
        $this->assertNotNull($configuration->date_modification);
    }

    public function test_legacy_json_settings_are_imported_once_into_database(): void
    {
        ConfigurationCabinet::query()->delete();

        Storage::disk('local')->put('cabinet.json', json_encode([
            'active_profile' => 'ramadan',
            'montant_acompte' => 135,
        ]));

        $service = app(CabinetPlanningService::class);

        $this->assertSame('ramadan', $service->activeProfileKey());
        $this->assertSame(135.0, $service->depositAmount());
        $this->assertDatabaseCount('configuration_cabinets', 1);

        $settings = ConfigurationCabinet::query()->firstOrFail()->configuration;

        $this->assertSame('ramadan', $settings['active_profile']);
        $this->assertSame(135, $settings['montant_acompte']);
        $this->assertArrayHasKey('profiles', $settings);
    }

    public function test_default_settings_are_materialized_in_database_on_first_read(): void
    {
        ConfigurationCabinet::query()->delete();

        $service = app(CabinetPlanningService::class);

        $this->assertSame('standard', $service->activeProfileKey());
        $this->assertDatabaseCount('configuration_cabinets', 1);

        $settings = ConfigurationCabinet::query()->firstOrFail()->configuration;

        $this->assertArrayHasKey('paiement_obligatoire', $settings);
        $this->assertArrayHasKey('delai_annulation_heures', $settings);
        $this->assertArrayHasKey('seuil_absences_blocage', $settings);
        $this->assertArrayHasKey('profiles', $settings);
    }

    private function planningPayload(array $overrides = []): array
    {
        return [
            'active_profile' => 'standard',
            'duree_creneau_minutes' => 30,
            'delai_reservation_jours' => 30,
            'gestion_urgences_activee' => false,
            'montant_acompte' => 100,
            'paiement_obligatoire' => true,
            'delai_annulation_heures' => 24,
            'delai_reponse_reprogrammation_jours' => 3,
            'seuil_absences_blocage' => 2,
            'valeur_reduction_compensation' => 12.5,
            'reduction_fidelite_activee' => true,
            'seuil_visites_reduction_fidelite' => 4,
            'valeur_reduction_fidelite' => 8.5,
            'nom_cabinet' => 'Cabinet Sourire',
            'slogan_cabinet' => 'Votre sourire suivi',
            'logo_cabinet' => '/storage/logo-cabinet.png',
            'email_cabinet' => 'contact@cabinet.test',
            'telephone_cabinet' => '05 22 11 22 33',
            'adresse_cabinet' => 'Avenue Hassan II, Casablanca',
            ...$overrides,
        ];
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

    private function storeCabinetSettings(array $settings): void
    {
        $configuration = ConfigurationCabinet::query()->firstOrNew();
        $configuration->configuration = $settings;
        $configuration->date_modification = now();
        $configuration->save();
    }

    private function storedCabinetSettings(): array
    {
        return ConfigurationCabinet::query()->firstOrFail()->configuration;
    }

    private function assertPlanningSettingsPayload(Assert $page): Assert
    {
        return $page
            ->where('planningSettings.current.active_profile', 'ramadan')
            ->where('planningSettings.current.profile_label', 'Ramadan')
            ->where('planningSettings.current.duree_creneau_minutes', 45)
            ->where('planningSettings.current.echelle_reservation_jours', 21)
            ->where('planningSettings.current.delai_reservation_jours', 21)
            ->where('planningSettings.current.gestion_urgences_activee', true)
            ->where('planningSettings.current.montant_acompte', 175.75)
            ->where('planningSettings.current.paiement_obligatoire', false)
            ->where('planningSettings.current.delai_annulation_heures', 48)
            ->where('planningSettings.current.delai_reponse_reprogrammation_jours', 6)
            ->where('planningSettings.current.seuil_absences_blocage', 5)
            ->where('planningSettings.current.valeur_reduction_compensation', 9.5)
            ->where('planningSettings.current.reduction_fidelite_activee', false)
            ->where('planningSettings.current.seuil_visites_reduction_fidelite', 7)
            ->where('planningSettings.current.valeur_reduction_fidelite', 14.25)
            ->where('planningSettings.current.nom_cabinet', 'Clinique Dentaire QA')
            ->where('planningSettings.current.slogan_cabinet', 'Controle qualite du planning')
            ->where('planningSettings.current.logo_cabinet', '/storage/logos/qa-logo.png')
            ->where('planningSettings.current.email_cabinet', 'qa@cabinet.test')
            ->where('planningSettings.current.telephone_cabinet', '05 22 99 88 77')
            ->where('planningSettings.current.adresse_cabinet', '12 Rue Test, Casablanca');
    }

    private function pngImageContent(int $width, int $height): string
    {
        $raw = '';

        for ($row = 0; $row < $height; $row++) {
            $raw .= "\x00".str_repeat("\x00\xbf\xd4\xff", $width);
        }

        return "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0))
            .$this->pngChunk('IDAT', gzcompress($raw))
            .$this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
