<?php

namespace App\Services;

use App\Models\ConfigurationCabinet;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Service de configuration globale du cabinet.
 *
 * Il lit les parametres dynamiques en base et fournit au reste du projet des
 * valeurs normalisees pour les horaires, l'acompte, l'annulation, les absences
 * et les reductions. C'est la source unique des regles parametrables.
 */
class CabinetPlanningService
{
    private const SETTINGS_FILE = 'cabinet.json';

    // Semaine de demonstration affichee dans le panneau secretaire.
    private const WEEK_DATES = [
        1 => '2026-04-20',
        2 => '2026-04-21',
        3 => '2026-04-22',
        4 => '2026-04-23',
        5 => '2026-04-24',
        6 => '2026-04-25',
        0 => '2026-04-26',
    ];

    private ?array $resolvedSettings = null;

    // Configuration simple exposee au reste du projet.
    public function slotDurationMinutes(): int
    {
        return max(5, (int) ($this->resolvedSettings()['duree_creneau_minutes'] ?? 30));
    }

    public function bookingWindowDays(): int
    {
        return max(1, min(30, (int) ($this->resolvedSettings()['echelle_reservation_jours'] ?? 30)));
    }

    public function emergencyRequestsEnabled(): bool
    {
        return (bool) ($this->resolvedSettings()['gestion_urgences_activee'] ?? false);
    }

    public function cabinetName(): string
    {
        $name = trim((string) ($this->resolvedSettings()['nom_cabinet'] ?? ''));

        return $name === '' ? 'Cabinet Dentaire' : $name;
    }

    public function cabinetSlogan(): string
    {
        $slogan = trim((string) ($this->resolvedSettings()['slogan_cabinet'] ?? ''));

        return $slogan === '' ? 'Soins et suivi patient' : $slogan;
    }

    public function cabinetLogo(): ?string
    {
        $logo = trim((string) ($this->resolvedSettings()['logo_cabinet'] ?? ''));

        return $logo === '' ? null : $logo;
    }

    public function cabinetEmail(): ?string
    {
        $email = trim((string) ($this->resolvedSettings()['email_cabinet'] ?? ''));

        return $email === '' ? null : $email;
    }

    public function cabinetPhone(): ?string
    {
        $phone = trim((string) ($this->resolvedSettings()['telephone_cabinet'] ?? ''));

        return $phone === '' ? null : $phone;
    }

    public function cabinetAddress(): ?string
    {
        $address = trim((string) ($this->resolvedSettings()['adresse_cabinet'] ?? ''));

        return $address === '' ? null : $address;
    }

    public function publicContactPayload(): array
    {
        return [
            'telephone' => $this->cabinetPhone(),
            'adresse' => $this->cabinetAddress(),
        ];
    }

    public function publicIdentityPayload(): array
    {
        return [
            'nom' => $this->cabinetName(),
            'slogan' => $this->cabinetSlogan(),
            'logo' => $this->cabinetLogo(),
            'email' => $this->cabinetEmail(),
            ...$this->publicContactPayload(),
            'initiales' => $this->cabinetInitials(),
        ];
    }

    public function mailIdentityPayload(): array
    {
        $identity = $this->publicIdentityPayload();

        return [
            ...$identity,
            'logo_url' => $this->absoluteAssetUrl($identity['logo']),
        ];
    }

    public function depositAmount(): float
    {
        return max(0, (float) ($this->resolvedSettings()['montant_acompte'] ?? 0));
    }

    // Regle metier : si true, un RDV demande devient confirme seulement apres paiement.
    public function paymentRequired(): bool
    {
        return (bool) ($this->resolvedSettings()['paiement_obligatoire'] ?? true);
    }

    public function cancellationDelayHours(): int
    {
        return max(0, (int) ($this->resolvedSettings()['delai_annulation_heures'] ?? 24));
    }

    public function reprogrammingResponseDays(): int
    {
        return max(1, min(30, (int) ($this->resolvedSettings()['delai_reponse_reprogrammation_jours'] ?? 2)));
    }

    public function absenceBlockingThreshold(): int
    {
        return max(1, (int) ($this->resolvedSettings()['seuil_absences_blocage'] ?? 2));
    }

    public function compensationReductionRate(): float
    {
        return max(0, min(100, (float) ($this->resolvedSettings()['valeur_reduction_compensation'] ?? 0)));
    }

    // Regles de fidelite configurees par le cabinet.
    public function fidelityReductionEnabled(): bool
    {
        return (bool) ($this->resolvedSettings()['reduction_fidelite_activee'] ?? true);
    }

    public function fidelityVisitThreshold(): int
    {
        return max(1, (int) ($this->resolvedSettings()['seuil_visites_reduction_fidelite'] ?? 3));
    }

    public function fidelityReductionRate(): float
    {
        return max(0, min(100, (float) ($this->resolvedSettings()['valeur_reduction_fidelite'] ?? 10)));
    }

    public function activeProfileKey(): string
    {
        $configured = (string) ($this->resolvedSettings()['active_profile'] ?? 'standard');

        return array_key_exists($configured, $this->profiles()) ? $configured : 'standard';
    }

    public function activeProfile(): array
    {
        return $this->profiles()[$this->activeProfileKey()] ?? $this->profiles()['standard'];
    }

    public function activeProfileLabel(): string
    {
        return (string) __(
            "messages.planning.profiles.{$this->activeProfileKey()}.label",
            [],
            app()->getLocale()
        );
    }

    public function activeProfileDescription(): string
    {
        return (string) __(
            "messages.planning.profiles.{$this->activeProfileKey()}.description",
            [],
            app()->getLocale()
        );
    }

    public function pauseEnabled(): bool
    {
        return (bool) ($this->activeProfile()['pause_enabled'] ?? false);
    }

    public function availableProfiles(): array
    {
        return collect($this->profiles())
            ->map(function (array $profile, string $key) {
                return [
                    'key' => $key,
                    'label' => __("messages.planning.profiles.{$key}.label"),
                    'description' => __("messages.planning.profiles.{$key}.description"),
                    'pause_enabled' => (bool) ($profile['pause_enabled'] ?? false),
                ];
            })
            ->values()
            ->all();
    }

    public function settingsPayload(): array
    {
        return [
            'current' => [
                'montant_acompte' => $this->depositAmount(),
                'paiement_obligatoire' => $this->paymentRequired(),
                'delai_annulation_heures' => $this->cancellationDelayHours(),
                'delai_reponse_reprogrammation_jours' => $this->reprogrammingResponseDays(),
                'seuil_absences_blocage' => $this->absenceBlockingThreshold(),
                'valeur_reduction_compensation' => $this->compensationReductionRate(),
                'reduction_fidelite_activee' => $this->fidelityReductionEnabled(),
                'seuil_visites_reduction_fidelite' => $this->fidelityVisitThreshold(),
                'valeur_reduction_fidelite' => $this->fidelityReductionRate(),
                'active_profile' => $this->activeProfileKey(),
                'profile_label' => $this->activeProfileLabel(),
                'profile_description' => $this->activeProfileDescription(),
                'duree_creneau_minutes' => $this->slotDurationMinutes(),
                'echelle_reservation_jours' => $this->bookingWindowDays(),
                'delai_reservation_jours' => $this->bookingWindowDays(),
                'pause_enabled' => $this->pauseEnabled(),
                'gestion_urgences_activee' => $this->emergencyRequestsEnabled(),
                'nom_cabinet' => $this->cabinetName(),
                'slogan_cabinet' => $this->cabinetSlogan(),
                'logo_cabinet' => $this->cabinetLogo(),
                'email_cabinet' => $this->cabinetEmail(),
                'telephone_cabinet' => $this->cabinetPhone(),
                'adresse_cabinet' => $this->cabinetAddress(),
                'day_start' => $this->displayDayStart(),
                'day_end' => $this->displayDayEnd(),
            ],
            'profiles' => $this->availableProfiles(),
            'week_preview' => $this->weekPreview(),
        ];
    }

    /**
     * Sauvegarder les reglages globaux du planning.
     * Toute la generation des creneaux depend ensuite de ces valeurs.
     */
    public function updateSettings(array $data): array
    {
        $current = $this->resolvedSettings();

        $reservationWindowDays = (int) (
            $data['echelle_reservation_jours']
            ?? $data['delai_reservation_jours']
            ?? $current['echelle_reservation_jours']
            ?? $current['delai_reservation_jours']
        );

        $logoPath = trim((string) ($data['logo_cabinet'] ?? $current['logo_cabinet'] ?? ''));

        if (($data['logo_cabinet_file'] ?? null) instanceof UploadedFile) {
            $logoPath = $this->storeCabinetLogo(
                $data['logo_cabinet_file'],
                $current['logo_cabinet'] ?? null
            );
        }

        $next = [
            'montant_acompte' => (float) ($data['montant_acompte'] ?? $current['montant_acompte']),
            'paiement_obligatoire' => (bool) ($data['paiement_obligatoire'] ?? $current['paiement_obligatoire']),
            'delai_annulation_heures' => (int) ($data['delai_annulation_heures'] ?? $current['delai_annulation_heures']),
            'delai_reponse_reprogrammation_jours' => (int) ($data['delai_reponse_reprogrammation_jours'] ?? $current['delai_reponse_reprogrammation_jours']),
            'seuil_absences_blocage' => (int) ($data['seuil_absences_blocage'] ?? $current['seuil_absences_blocage']),
            'valeur_reduction_compensation' => (float) ($data['valeur_reduction_compensation'] ?? $current['valeur_reduction_compensation']),
            'reduction_fidelite_activee' => (bool) ($data['reduction_fidelite_activee'] ?? $current['reduction_fidelite_activee']),
            'seuil_visites_reduction_fidelite' => (int) ($data['seuil_visites_reduction_fidelite'] ?? $current['seuil_visites_reduction_fidelite']),
            'valeur_reduction_fidelite' => (float) ($data['valeur_reduction_fidelite'] ?? $current['valeur_reduction_fidelite']),
            'active_profile' => $data['active_profile'] ?? $current['active_profile'],
            'duree_creneau_minutes' => (int) ($data['duree_creneau_minutes'] ?? $current['duree_creneau_minutes']),
            'echelle_reservation_jours' => $reservationWindowDays,
            'delai_reservation_jours' => $reservationWindowDays,
            'gestion_urgences_activee' => (bool) ($data['gestion_urgences_activee'] ?? $current['gestion_urgences_activee']),
            'nom_cabinet' => trim((string) ($data['nom_cabinet'] ?? $current['nom_cabinet'] ?? '')),
            'slogan_cabinet' => trim((string) ($data['slogan_cabinet'] ?? $current['slogan_cabinet'] ?? '')),
            'logo_cabinet' => $logoPath,
            'email_cabinet' => trim((string) ($data['email_cabinet'] ?? $current['email_cabinet'] ?? '')),
            'telephone_cabinet' => trim((string) ($data['telephone_cabinet'] ?? $current['telephone_cabinet'] ?? '')),
            'adresse_cabinet' => trim((string) ($data['adresse_cabinet'] ?? $current['adresse_cabinet'] ?? '')),
        ];

        $next['profiles'] = $current['profiles'] ?? $this->defaultProfiles();

        $this->persistSettings($next);

        $this->resolvedSettings = null;

        return $this->settingsPayload();
    }

    public function bookingWindowStart(): Carbon
    {
        return Carbon::today()->startOfDay();
    }

    // Fin de la fenetre de reservation patient.
    public function bookingWindowEnd(): Carbon
    {
        return Carbon::today()->addDays($this->bookingWindowDays())->endOfDay();
    }

    public function displayDayStart(): string
    {
        $startTimes = [];

        foreach ($this->daySchedules() as $intervals) {
            foreach ($intervals as [$start]) {
                $startTimes[] = $start;
            }
        }

        return $startTimes === [] ? '09:00' : min($startTimes);
    }

    public function displayDayEnd(): string
    {
        $endTimes = [];

        foreach ($this->daySchedules() as $intervals) {
            foreach ($intervals as [, $end]) {
                $endTimes[] = $end;
            }
        }

        return $endTimes === [] ? '18:30' : max($endTimes);
    }

    public function timeLabels(): array
    {
        $labels = [];
        $cursor = Carbon::createFromFormat('H:i', $this->displayDayStart());
        $end = Carbon::createFromFormat('H:i', $this->displayDayEnd());

        while ($cursor->lt($end)) {
            $labels[] = $cursor->format('H:i');
            $cursor->addMinutes($this->slotDurationMinutes());
        }

        return $labels;
    }

    public function workingIntervalsForDate(Carbon $date): array
    {
        return $this->daySchedules()[$date->dayOfWeek] ?? [];
    }

    public function isWorkingDay(Carbon $date): bool
    {
        return $this->workingIntervalsForDate($date) !== [];
    }

    public function isInsideBookingWindow(Carbon $dateDebut, Carbon $dateFin): bool
    {
        return $dateDebut->greaterThanOrEqualTo($this->bookingWindowStart())
            && $dateFin->lessThanOrEqualTo($this->bookingWindowEnd());
    }

    /**
     * Verifie qu'un creneau est bien entierement inclus dans les horaires
     * d'ouverture du jour.
     */
    public function isWorkingSlot(Carbon $dateDebut, Carbon $dateFin): bool
    {
        if (! $dateDebut->isSameDay($dateFin)) {
            return false;
        }

        foreach ($this->workingIntervalsForDate($dateDebut) as [$start, $end]) {
            $intervalStart = Carbon::createFromFormat(
                'Y-m-d H:i',
                $dateDebut->format('Y-m-d').' '.$start
            );
            $intervalEnd = Carbon::createFromFormat(
                'Y-m-d H:i',
                $dateDebut->format('Y-m-d').' '.$end
            );

            if ($dateDebut->greaterThanOrEqualTo($intervalStart) && $dateFin->lessThanOrEqualTo($intervalEnd)) {
                return true;
            }
        }

        return false;
    }

    public function scheduleMetadataForDate(Carbon $date): array
    {
        $intervals = $this->workingIntervalsForDate($date);

        if ($intervals === []) {
            return [
                'is_closed' => true,
                'label' => __('messages.planning.closed_label'),
                'detail' => __('messages.planning.closed_detail'),
            ];
        }

        $firstStart = $intervals[0][0];
        $lastEnd = $intervals[count($intervals) - 1][1];
        $detail = count($intervals) > 1
            ? implode(' / ', array_map(
                fn (array $interval) => "{$interval[0]}-{$interval[1]}",
                $intervals
            ))
            : ($date->dayOfWeek === 6
                ? __('messages.planning.saturday_morning')
                : __('messages.planning.continuous'));

        return [
            'is_closed' => false,
            'label' => "{$firstStart}-{$lastEnd}",
            'detail' => $detail,
        ];
    }

    /**
     * Charger d'abord la configuration en base si elle existe,
     * sinon retomber sur les valeurs du fichier config/cabinet.php.
     */
    private function resolvedSettings(): array
    {
        if ($this->resolvedSettings !== null) {
            return $this->resolvedSettings;
        }

        $defaults = $this->defaultSettings();

        $stored = $this->storedSettings();

        return $this->resolvedSettings = [
            'montant_acompte' => $stored['montant_acompte'] ?? $defaults['montant_acompte'],
            'paiement_obligatoire' => $stored['paiement_obligatoire'] ?? $defaults['paiement_obligatoire'],
            'delai_annulation_heures' => $stored['delai_annulation_heures'] ?? $defaults['delai_annulation_heures'],
            'delai_reponse_reprogrammation_jours' => $stored['delai_reponse_reprogrammation_jours'] ?? $defaults['delai_reponse_reprogrammation_jours'],
            'seuil_absences_blocage' => $stored['seuil_absences_blocage'] ?? $defaults['seuil_absences_blocage'],
            'valeur_reduction_compensation' => $stored['valeur_reduction_compensation'] ?? $defaults['valeur_reduction_compensation'],
            'reduction_fidelite_activee' => $stored['reduction_fidelite_activee'] ?? $defaults['reduction_fidelite_activee'],
            'seuil_visites_reduction_fidelite' => $stored['seuil_visites_reduction_fidelite'] ?? $defaults['seuil_visites_reduction_fidelite'],
            'valeur_reduction_fidelite' => $stored['valeur_reduction_fidelite'] ?? $defaults['valeur_reduction_fidelite'],
            'duree_creneau_minutes' => $stored['duree_creneau_minutes'] ?? $defaults['duree_creneau_minutes'],
            'echelle_reservation_jours' => $stored['echelle_reservation_jours'] ?? $stored['delai_reservation_jours'] ?? $defaults['echelle_reservation_jours'],
            'delai_reservation_jours' => $stored['echelle_reservation_jours'] ?? $stored['delai_reservation_jours'] ?? $defaults['delai_reservation_jours'],
            'active_profile' => $stored['active_profile'] ?? $defaults['active_profile'],
            'gestion_urgences_activee' => $stored['gestion_urgences_activee'] ?? $defaults['gestion_urgences_activee'],
            'nom_cabinet' => $stored['nom_cabinet'] ?? $defaults['nom_cabinet'],
            'slogan_cabinet' => $stored['slogan_cabinet'] ?? $defaults['slogan_cabinet'],
            'logo_cabinet' => $stored['logo_cabinet'] ?? $defaults['logo_cabinet'],
            'email_cabinet' => $stored['email_cabinet'] ?? $defaults['email_cabinet'],
            'telephone_cabinet' => $stored['telephone_cabinet'] ?? $defaults['telephone_cabinet'],
            'adresse_cabinet' => $stored['adresse_cabinet'] ?? $defaults['adresse_cabinet'],
            'profiles' => $stored['profiles'] ?? $defaults['profiles'],
        ];
    }

    private function cabinetInitials(): string
    {
        $initials = collect(explode(' ', $this->cabinetName()))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => str($part)->substr(0, 1)->upper()->value())
            ->implode('');

        return $initials !== '' ? $initials : 'CD';
    }

    private function absoluteAssetUrl(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'data:')) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url(str_starts_with($path, '/') ? $path : "/{$path}");
    }

    private function storeCabinetLogo(UploadedFile $file, ?string $previousLogo): string
    {
        $path = $file->store('logos', 'public');

        $this->deleteStoredLogo($previousLogo);

        return "/storage/{$path}";
    }

    private function deleteStoredLogo(?string $logo): void
    {
        $logo = trim((string) $logo);
        $prefix = '/storage/';

        if (! str_starts_with($logo, $prefix)) {
            return;
        }

        $path = substr($logo, strlen($prefix));

        if (str_starts_with($path, 'logos/')) {
            Storage::disk('public')->delete($path);
        }
    }

    // Petit resume hebdomadaire pour l'ecran secretaire.
    private function weekPreview(): array
    {
        return collect(self::WEEK_DATES)
            ->map(function (string $date) {
                $carbonDate = Carbon::parse($date);
                $metadata = $this->scheduleMetadataForDate($carbonDate);

                return [
                    'day' => __('messages.calendar.days_long.'.$carbonDate->dayOfWeek),
                    'label' => $metadata['label'],
                    'detail' => $metadata['detail'],
                    'is_closed' => $metadata['is_closed'],
                ];
            })
            ->values()
            ->all();
    }

    private function storedSettings(): array
    {
        $configuration = ConfigurationCabinet::query()->first();

        if ($configuration !== null) {
            return (array) $configuration->configuration;
        }

        if (! Storage::disk('local')->exists(self::SETTINGS_FILE)) {
            $defaults = $this->defaultSettings();
            $this->persistSettings($defaults);

            return $defaults;
        }

        $decoded = json_decode(Storage::disk('local')->get(self::SETTINGS_FILE), true);

        if (! is_array($decoded)) {
            $defaults = $this->defaultSettings();
            $this->persistSettings($defaults);

            return $defaults;
        }

        // Compatibilite : importer une seule fois l'ancien fichier JSON local.
        $decoded['profiles'] ??= $this->defaultProfiles();
        $this->persistSettings($decoded);

        return $decoded;
    }

    // Profils standard / continuous / ramadan.
    private function profiles(): array
    {
        return (array) ($this->resolvedSettings()['profiles'] ?? $this->defaultProfiles());
    }

    private function defaultProfiles(): array
    {
        return (array) config('cabinet.planning.profiles', []);
    }

    private function defaultSettings(): array
    {
        return [
            'montant_acompte' => (float) config('cabinet.regles.montant_acompte', 0),
            'paiement_obligatoire' => (bool) config('cabinet.regles.paiement_obligatoire', true),
            'delai_annulation_heures' => (int) config('cabinet.regles.delai_annulation_heures', 24),
            'delai_reponse_reprogrammation_jours' => (int) config('cabinet.regles.delai_reponse_reprogrammation_jours', 2),
            'seuil_absences_blocage' => (int) config('cabinet.regles.seuil_absences_blocage', 2),
            'valeur_reduction_compensation' => (float) config('cabinet.regles.valeur_reduction_compensation', 0),
            'reduction_fidelite_activee' => (bool) config('cabinet.regles.reduction_fidelite_activee', true),
            'seuil_visites_reduction_fidelite' => (int) config('cabinet.regles.seuil_visites_reduction_fidelite', 3),
            'valeur_reduction_fidelite' => (float) config('cabinet.regles.valeur_reduction_fidelite', 10),
            'duree_creneau_minutes' => (int) config('cabinet.planning.duree_creneau_minutes', 30),
            'echelle_reservation_jours' => (int) config('cabinet.planning.echelle_reservation_jours', 30),
            'delai_reservation_jours' => (int) config('cabinet.planning.delai_reservation_jours', 30),
            'active_profile' => (string) config('cabinet.planning.active_profile', 'standard'),
            'gestion_urgences_activee' => (bool) config('cabinet.planning.gestion_urgences_activee', false),
            'nom_cabinet' => (string) config('cabinet.identite.nom', 'Cabinet Dentaire'),
            'slogan_cabinet' => (string) config('cabinet.identite.slogan', 'Soins et suivi patient'),
            'logo_cabinet' => (string) config('cabinet.identite.logo', ''),
            'email_cabinet' => (string) config('cabinet.identite.email', ''),
            'telephone_cabinet' => (string) config('cabinet.identite.telephone', ''),
            'adresse_cabinet' => (string) config('cabinet.identite.adresse', ''),
            'profiles' => $this->defaultProfiles(),
        ];
    }

    private function persistSettings(array $settings): void
    {
        $configuration = ConfigurationCabinet::query()->firstOrNew();
        $configuration->configuration = $settings;
        $configuration->date_modification = now();
        $configuration->save();
    }

    private function daySchedules(): array
    {
        return (array) ($this->activeProfile()['days'] ?? []);
    }
}
