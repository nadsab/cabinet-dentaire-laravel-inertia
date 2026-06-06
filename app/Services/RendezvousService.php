<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Indisponibilite;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Service central du module rendez-vous.
 *
 * Il concentre les regles metier du cahier de charge : verification des
 * disponibilites, paiement obligatoire, annulation, reductions, presence,
 * reprogrammation simplifiee et notifications.
 */
class RendezvousService
{
    public function __construct(
        private readonly CabinetPlanningService $planningService,
        private readonly RendezvousNotificationService $notificationService,
        private readonly PatientService $patientService,
        private readonly PatientAccessService $patientAccessService,
    ) {}

    /**
     * Source unique de lecture pour les pages Inertia.
     *
     * Comme le projet ne garde que deux comptes internes (MEDECIN et
     * SECRETAIRE), la visibilite est geree par les policies et non par un
     * filtre par utilisateur ici.
     */
    public function listVisibleTo(): Collection
    {
        $query = Rendezvous::query()
            ->with(['patient', 'medecin', 'avis'])
            ->orderBy('date_debut');

        return $query->get();
    }

    /**
     * Flux principal de creation d'un rendez-vous.
     *
     * Le controller valide la forme des donnees, puis ce service applique les
     * regles metier : patient non bloque, medecin existant, horaires, conflits,
     * indisponibilites, paiement et notifications.
     */
    public function createFor(array $data): Rendezvous
    {
        $patient = $this->resolvePatientForBooking($data['patient_id'] ?? null);

        if (! $patient) {
            throw new BusinessRuleException(
                __('messages.common.patient_profile_missing'),
                422,
                ['patient_id' => [__('messages.common.patient_profile_missing')]],
            );
        }

        if ($patient->est_bloque) {
            throw new BusinessRuleException(
                __('messages.appointments.blocked_patient'),
                403,
                ['patient_id' => [__('messages.appointments.blocked_patient')]],
            );
        }

        $medecinId = (int) ($data['medecin_id'] ?? User::query()->where('role', 'MEDECIN')->value('id'));

        if (! $medecinId || ! User::query()->whereKey($medecinId)->where('role', 'MEDECIN')->exists()) {
            throw new BusinessRuleException(
                __('messages.common.doctor_missing'),
                422,
                ['medecin_id' => [__('messages.common.doctor_missing')]],
            );
        }

        $dateDebut = Carbon::parse($data['date_debut']);
        $dateFin = isset($data['date_fin'])
                ? Carbon::parse($data['date_fin'])
                : $dateDebut->copy()->addMinutes($this->planningService->slotDurationMinutes());

        if (! $this->planningService->isInsideBookingWindow($dateDebut, $dateFin)) {
            throw new BusinessRuleException(
                __('messages.appointments.booking_window', [
                    'days' => $this->planningService->bookingWindowDays(),
                ]),
                422,
                ['date_debut' => [__('messages.appointments.booking_window', [
                    'days' => $this->planningService->bookingWindowDays(),
                ])]],
            );
        }

        if (! $this->planningService->isWorkingSlot($dateDebut, $dateFin)) {
            throw new BusinessRuleException(
                __('messages.appointments.outside_hours'),
                422,
                ['date_debut' => [__('messages.appointments.outside_hours')]],
            );
        }

        if ($this->patientAlreadyBookedThatDay($patient->id, $dateDebut)) {
            throw new BusinessRuleException(
                __('messages.appointments.already_booked_today'),
                409,
                ['date_debut' => [__('messages.appointments.already_booked_today')]],
            );
        }

        if ($this->hasAppointmentConflict($medecinId, $dateDebut, $dateFin)) {
            throw new BusinessRuleException(
                __('messages.appointments.doctor_slot_taken'),
                409,
                ['date_debut' => [__('messages.appointments.doctor_slot_taken')]],
            );
        }

        if ($this->hasBlockedSlotConflict($medecinId, $dateDebut, $dateFin)) {
            throw new BusinessRuleException(
                __('messages.appointments.slot_blocked'),
                409,
                ['date_debut' => [__('messages.appointments.slot_blocked')]],
            );
        }

        $paymentRequired = $this->planningService->paymentRequired();

        try {
            $rendezvous = DB::transaction(function () use ($patient, $medecinId, $dateDebut, $dateFin, $data, $paymentRequired) {
                // Si l'acompte est obligatoire, le RDV reste une demande tant que le paiement n'est pas valide.
                return Rendezvous::query()->create([
                    'patient_id' => $patient->id,
                    'medecin_id' => $medecinId,
                    'date_debut' => $dateDebut,
                    'date_fin' => $dateFin,
                    'statut' => $paymentRequired ? 'DEMANDE' : 'CONFIRME',
                    'paiement_statut' => 'NON_PAYE',
                    'montant_acompte' => $this->planningService->depositAmount(),
                    'mode_paiement' => 'SIMULATION',
                    'presence_statut' => 'PREVU',
                    'reduction_appliquee' => $paymentRequired ? 0 : $this->patientService->fidelityRateFor($patient),
                    'motif' => $data['motif'] ?? null,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw new BusinessRuleException(
                    __('messages.appointments.doctor_slot_taken'),
                    409,
                    ['date_debut' => [__('messages.appointments.doctor_slot_taken')]],
                );
            }

            throw $exception;
        }

        $rendezvous->load(['patient', 'medecin', 'avis']);

        if (! $paymentRequired) {
            $this->notificationService->sendForEvent($rendezvous, 'CONFIRMATION_RDV');
        }

        return $rendezvous;
    }

    /**
     * Entree publique du diagramme de cas d'utilisation.
     *
     * Le patient ne possede pas de compte User : on cree ou met a jour son
     * dossier metier a partir de l'email, puis on enregistre une demande de
     * rendez-vous qui sera traitee par le secretariat.
     */
    public function createPublicRequest(array $data): Rendezvous
    {
        $email = strtolower(trim((string) $data['email']));
        $patientPayload = [
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => $email,
            'telephone' => $data['telephone'],
        ];

        if (! blank($data['date_naissance'] ?? null)) {
            $patientPayload['date_naissance'] = $data['date_naissance'];
        }

        if (array_key_exists('adresse', $data)) {
            $patientPayload['adresse'] = blank($data['adresse']) ? null : $data['adresse'];
        }

        $patient = DB::transaction(function () use ($email, $patientPayload) {
            $patient = Patient::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($patient) {
                $patient->fill($patientPayload);
                $patient->save();

                return $patient->refresh();
            }

            return Patient::query()->create($patientPayload);
        });

        if ($patient->est_bloque) {
            throw new BusinessRuleException(
                __('messages.appointments.blocked_patient'),
                403,
                ['email' => [__('messages.appointments.blocked_patient')]],
            );
        }

        return $this->createFor([
            'patient_id' => $patient->id,
            'date_debut' => $data['date_debut'],
            'motif' => $data['motif'] ?? null,
        ]);
    }

    public function publicPendingPaymentPayload(?int $rendezvousId): ?array
    {
        if (! $rendezvousId) {
            return null;
        }

        $rendezvous = Rendezvous::query()
            ->select(['id', 'statut', 'paiement_statut', 'montant_acompte'])
            ->find($rendezvousId);

        if (! $rendezvous || ! $this->requiresPublicDemoPayment($rendezvous)) {
            return null;
        }

        return [
            'id' => $rendezvous->id,
            'montant_acompte' => (float) $rendezvous->montant_acompte,
        ];
    }

    public function confirmPublicDemoPayment(Rendezvous $rendezvous): Rendezvous
    {
        if (! $this->requiresPublicDemoPayment($rendezvous)) {
            throw new BusinessRuleException(
                __('messages.appointments.public_payment_unavailable'),
                422,
                ['payment' => [__('messages.appointments.public_payment_unavailable')]],
            );
        }

        $shouldNotifyConfirmation = false;

        DB::transaction(function () use ($rendezvous, &$shouldNotifyConfirmation) {
            $rendezvous->loadMissing('patient');

            $shouldNotifyConfirmation = $this->applyPaidPayment($rendezvous, [
                'mode_paiement' => 'SIMULATION',
            ]);
        });

        $rendezvous->load(['patient', 'medecin', 'avis']);

        if ($shouldNotifyConfirmation) {
            $this->notificationService->sendForEvent($rendezvous, 'CONFIRMATION_RDV');
        }

        return $rendezvous->refresh()->load(['patient', 'medecin', 'avis']);
    }

    public function requiresPublicDemoPayment(Rendezvous $rendezvous): bool
    {
        return $this->planningService->paymentRequired()
            && $rendezvous->statut === 'DEMANDE'
            && $rendezvous->paiement_statut === 'NON_PAYE';
    }

    public function cancel(User $actor, Rendezvous $rendezvous): Rendezvous
    {
        if (! $this->canAccessAppointment($actor, $rendezvous)) {
            throw new BusinessRuleException(
                __('messages.common.unauthorized'),
                403,
            );
        }

        $hoursBeforeAppointment = now()->diffInHours(Carbon::parse($rendezvous->date_debut), false);
        $requiredDelay = $this->planningService->cancellationDelayHours();

        if ($hoursBeforeAppointment < $requiredDelay) {
            throw new BusinessRuleException(
                __('messages.appointments.cancel_too_late', ['hours' => $requiredDelay]),
                403,
            );
        }

        $previousStatus = $rendezvous->statut;

        DB::transaction(function () use ($rendezvous, $previousStatus) {
            $rendezvous->update($this->cancellationPayload($rendezvous, $previousStatus));

            if ($previousStatus === 'CONFIRME') {
                $this->createReprogrammingRequest($rendezvous);
            }
        });

        $rendezvous->load(['patient', 'medecin', 'avis']);
        $this->notifyStatusTransition($rendezvous, $previousStatus, 'ANNULE');

        return $rendezvous;
    }

    public function updateStatus(Rendezvous $rendezvous, string $status): Rendezvous
    {
        if ($status === 'CONFIRME'
            && $this->planningService->paymentRequired()
            && $rendezvous->paiement_statut !== 'PAYE') {
            throw new BusinessRuleException(
                __('messages.appointments.payment_required_before_confirmation'),
                422,
                ['statut' => [__('messages.appointments.payment_required_before_confirmation')]],
            );
        }

        $previousStatus = $rendezvous->statut;
        $payload = ['statut' => $status];

        if ($status === 'CONFIRME') {
            $payload['reduction_appliquee'] = $this->patientService->fidelityRateFor($rendezvous->patient);
        }

        if ($status === 'ANNULE') {
            $payload = $this->cancellationPayload($rendezvous, $previousStatus);
        }

        DB::transaction(function () use ($rendezvous, $status, $payload, $previousStatus) {
            $rendezvous->update($payload);

            if ($status === 'ANNULE' && $previousStatus === 'CONFIRME') {
                $this->createReprogrammingRequest($rendezvous);
            }
        });

        $rendezvous->load(['patient', 'medecin', 'avis']);

        $this->notifyStatusTransition($rendezvous, $previousStatus, $status);

        return $rendezvous;
    }

    public function updatePayment(
        User $actor,
        Rendezvous $rendezvous,
        string $paymentStatus,
        array $paymentData = [],
    ): Rendezvous {
        if (! $this->canAccessAppointment($actor, $rendezvous)) {
            throw new BusinessRuleException(__('messages.common.unauthorized'), 403);
        }

        if ($rendezvous->statut === 'ANNULE') {
            throw new BusinessRuleException(
                __('messages.appointments.payment_forbidden'),
                403,
            );
        }

        $shouldNotifyConfirmation = false;

        DB::transaction(function () use ($rendezvous, $paymentStatus, $paymentData, &$shouldNotifyConfirmation) {
            $rendezvous->loadMissing('patient');

            if ($paymentStatus === 'NON_PAYE') {
                if ($rendezvous->statut === 'CONFIRME' && $this->planningService->paymentRequired()) {
                    throw new BusinessRuleException(
                        __('messages.appointments.payment_downgrade_forbidden'),
                        422,
                        ['statut_paiement' => [__('messages.appointments.payment_downgrade_forbidden')]],
                    );
                }

                $rendezvous->update([
                    'paiement_statut' => 'NON_PAYE',
                    'montant_acompte' => $paymentData['montant_acompte'] ?? $this->planningService->depositAmount(),
                    'date_paiement' => null,
                    'mode_paiement' => $paymentData['mode_paiement'] ?? 'SIMULATION',
                ]);

                return;
            }

            $shouldNotifyConfirmation = $this->applyPaidPayment($rendezvous, $paymentData);
        });

        $rendezvous->load(['patient', 'medecin', 'avis']);

        if ($shouldNotifyConfirmation) {
            $this->notificationService->sendForEvent($rendezvous, 'CONFIRMATION_RDV');
        }

        return $rendezvous;
    }

    private function applyPaidPayment(Rendezvous $rendezvous, array $paymentData = []): bool
    {
        $previousStatus = $rendezvous->statut;

        $payload = [
            'paiement_statut' => 'PAYE',
            'montant_acompte' => $paymentData['montant_acompte'] ?? $this->planningService->depositAmount(),
            'date_paiement' => now(),
            'mode_paiement' => $paymentData['mode_paiement'] ?? 'SIMULATION',
        ];

        $shouldNotifyConfirmation = false;

        if ($previousStatus === 'DEMANDE') {
            // Paiement simule valide : le rendez-vous est confirme automatiquement.
            $payload['statut'] = 'CONFIRME';
            $payload['reduction_appliquee'] = $this->patientService->fidelityRateFor($rendezvous->patient);
            $shouldNotifyConfirmation = true;
        }

        $rendezvous->update($payload);

        return $shouldNotifyConfirmation;
    }

    private function notifyStatusTransition(Rendezvous $rendezvous, string $previousStatus, string $nextStatus): void
    {
        if ($previousStatus === $nextStatus) {
            return;
        }

        if ($nextStatus === 'CONFIRME') {
            $this->notificationService->sendForEvent($rendezvous, 'CONFIRMATION_RDV');

            return;
        }

        if ($nextStatus === 'ANNULE' && $previousStatus === 'CONFIRME') {
            $this->notificationService->sendForEvent($rendezvous, 'ANNULATION_RDV');
        }
    }

    private function cancellationPayload(Rendezvous $rendezvous, string $previousStatus): array
    {
        $payload = [
            'statut' => 'ANNULE',
            'reduction_appliquee' => $this->planningService->compensationReductionRate(),
        ];

        if ($previousStatus === 'CONFIRME' && $rendezvous->paiement_statut === 'PAYE') {
            $payload['montant_acompte_rembourse'] = (float) $rendezvous->montant_acompte;
            $payload['date_remboursement_acompte'] = now();
            $payload['mode_remboursement_acompte'] = 'SIMULATION';
        }

        return $payload;
    }

    public function updatePresence(Rendezvous $rendezvous, string $presenceStatus): Rendezvous
    {
        if ($rendezvous->statut !== 'CONFIRME') {
            throw new BusinessRuleException(
                __('messages.appointments.presence_only_confirmed'),
                422,
                ['statut_presence' => [__('messages.appointments.presence_only_confirmed')]],
            );
        }

        $previous = $rendezvous->presence_statut;
        $patient = $rendezvous->patient;

        if ($previous !== $presenceStatus) {
            if ($previous === 'ABSENT' && $patient->nombre_absences > 0) {
                $patient->decrement('nombre_absences');
                $patient->refresh();
            }

            if ($presenceStatus === 'ABSENT') {
                $patient->increment('nombre_absences');
                $patient->refresh();
            }

            $shouldBlock = $patient->nombre_absences >= $this->planningService->absenceBlockingThreshold();

            $patient->forceFill([
                'est_bloque' => $shouldBlock,
                'motif_blocage' => $shouldBlock ? __('messages.appointments.blocked_patient') : $patient->motif_blocage,
                'source_blocage' => $shouldBlock ? 'SYSTEME' : $patient->source_blocage,
                'date_blocage' => $shouldBlock && ! $patient->date_blocage ? now() : $patient->date_blocage,
            ])->save();
        }

        $rendezvous->update([
            'presence_statut' => $presenceStatus,
        ]);

        if ($previous !== $presenceStatus && $presenceStatus === 'PRESENT') {
            $this->patientAccessService->issueReviewLink($rendezvous->refresh());
        }

        return $rendezvous->load(['patient', 'medecin', 'avis']);
    }

    /**
     * Payload de planning partage par les interfaces Inertia.
     *
     * Ce tableau alimente le calendrier cote React sans exposer d'API separee :
     * chaque creneau recoit un etat simple que l'interface peut afficher.
     */
    public function disponibilitesFor(?Carbon $selectedDate = null): array
    {
        $selectedDate ??= Carbon::today();
        $selectedDate = $selectedDate->copy()->startOfDay();
        $monthStart = $selectedDate->copy()->startOfMonth();
        $monthEnd = $selectedDate->copy()->endOfMonth();
        $windowStart = $this->planningService->bookingWindowStart()->copy()->startOfDay();
        $windowEnd = $this->planningService->bookingWindowEnd()->copy()->endOfDay();
        $rangeStart = $windowStart->copy()->startOfDay();
        $rangeEnd = $windowEnd->copy()->startOfDay();
        $medecinId = User::query()->where('role', 'MEDECIN')->value('id');
        $appointments = collect();
        $blockedSlots = collect();

        if ($medecinId) {
            $appointments = Rendezvous::query()
                ->where('medecin_id', $medecinId)
                ->where('statut', '!=', 'ANNULE')
                ->where('date_debut', '<', $rangeEnd->copy()->endOfDay())
                ->where('date_fin', '>', $rangeStart->copy()->startOfDay())
                ->get(['id', 'date_debut', 'date_fin']);

            $blockedSlots = Indisponibilite::query()
                ->where('medecin_id', $medecinId)
                ->where('date_debut', '<', $rangeEnd->copy()->endOfDay())
                ->where('date_fin', '>', $rangeStart->copy()->startOfDay())
                ->get(['id', 'date_debut', 'date_fin']);
        }

        $days = [];
        $timeLabels = $this->planningService->timeLabels();

        for ($cursor = $rangeStart->copy(); $cursor->lte($rangeEnd); $cursor->addDay()) {
            $schedule = $this->planningService->scheduleMetadataForDate($cursor);
            $counts = [
                'available' => 0,
                'reserved' => 0,
                'blocked' => 0,
                'closed' => 0,
                'past' => 0,
                'out_of_window' => 0,
            ];
            $slots = [];

            foreach ($timeLabels as $timeLabel) {
                $slotStart = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $cursor->format('Y-m-d').' '.$timeLabel,
                );
                $slotEnd = $slotStart->copy()->addMinutes($this->planningService->slotDurationMinutes());
                [$state, $label] = $this->resolveSlotState(
                    $slotStart,
                    $slotEnd,
                    $windowStart,
                    $windowEnd,
                    $appointments,
                    $blockedSlots,
                    (bool) $medecinId,
                );

                $counts[$state]++;
                $slots[] = [
                    'start' => $slotStart->toDateTimeString(),
                    'end' => $slotEnd->toDateTimeString(),
                    'time' => $timeLabel,
                    'state' => $state,
                    'label' => $label,
                    'bookable' => $state === 'available',
                ];
            }

            $days[] = [
                'date' => $cursor->toDateString(),
                'label_short' => $this->formatDayShort($cursor),
                'label_full' => $this->formatDayFull($cursor),
                'is_closed' => $schedule['is_closed'],
                'schedule_label' => $schedule['label'],
                'schedule_detail' => $schedule['detail'],
                'is_today' => $cursor->isSameDay(Carbon::today()),
                'is_selected' => $cursor->isSameDay($selectedDate),
                'in_window' => $cursor->betweenIncluded($windowStart, $windowEnd),
                'summary_state' => $this->resolveDaySummaryState($counts),
                'available_count' => $counts['available'],
                'reserved_count' => $counts['reserved'],
                'blocked_count' => $counts['blocked'],
                'slots' => $slots,
            ];
        }

        return [
            'meta' => [
                'selected_date' => $selectedDate->toDateString(),
                'month_label' => $this->formatMonthLabel($selectedDate),
                'month_start' => $monthStart->toDateString(),
                'month_end' => $monthEnd->toDateString(),
                'range_start' => $rangeStart->toDateString(),
                'range_end' => $rangeEnd->toDateString(),
                'window_start' => $windowStart->toDateString(),
                'window_end' => $windowEnd->toDateString(),
                'slot_minutes' => $this->planningService->slotDurationMinutes(),
                'day_start' => $this->planningService->displayDayStart(),
                'day_end' => $this->planningService->displayDayEnd(),
                'max_booking_days' => $this->planningService->bookingWindowDays(),
                'delai_annulation_heures' => $this->planningService->cancellationDelayHours(),
                'delai_reponse_reprogrammation_jours' => $this->planningService->reprogrammingResponseDays(),
                'montant_acompte' => $this->planningService->depositAmount(),
                'paiement_obligatoire' => $this->planningService->paymentRequired(),
                'seuil_absences_blocage' => $this->planningService->absenceBlockingThreshold(),
                'reduction_fidelite_activee' => $this->planningService->fidelityReductionEnabled(),
                'seuil_visites_reduction_fidelite' => $this->planningService->fidelityVisitThreshold(),
                'valeur_reduction_fidelite' => $this->planningService->fidelityReductionRate(),
                'has_medecin' => (bool) $medecinId,
                'profile_key' => $this->planningService->activeProfileKey(),
                'profile_label' => $this->planningService->activeProfileLabel(),
                'profile_description' => $this->planningService->activeProfileDescription(),
                'pause_enabled' => $this->planningService->pauseEnabled(),
                'gestion_urgences_activee' => $this->planningService->emergencyRequestsEnabled(),
            ],
            'days' => $days,
        ];
    }

    public function dashboardSummary(): array
    {
        return [
            'demandes_en_attente' => Rendezvous::query()->where('statut', 'DEMANDE')->count(),
            'confirmes' => Rendezvous::query()->where('statut', 'CONFIRME')->count(),
            'aujourdhui' => Rendezvous::query()->whereDate('date_debut', today())->count(),
            'patients_bloques' => Patient::query()->where('est_bloque', true)->count(),
        ];
    }

    public function availableDoctors(): Collection
    {
        return User::query()
            ->where('role', 'MEDECIN')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role'])
            ->map(fn (User $doctor) => [
                'id' => $doctor->id,
                'nom' => $doctor->name,
                'email' => $doctor->email,
                'specialite' => 'Chirurgie dentaire',
            ]);
    }

    public function respondToReprogramming(
        User $actor,
        Rendezvous $rendezvous,
        string $status,
        ?string $chosenStart = null,
    ): Rendezvous {
        $rendezvous->loadMissing(['patient', 'medecin']);

        if (! $this->canAccessAppointment($actor, $rendezvous)) {
            throw new BusinessRuleException(__('messages.common.unauthorized'), 403);
        }

        if ($rendezvous->reprogrammation_statut !== 'EN_ATTENTE') {
            throw new BusinessRuleException(
                __('messages.reprogramming.proposal_not_pending'),
                422,
                ['statut_proposition' => [__('messages.reprogramming.proposal_not_pending')]],
            );
        }

        if (now()->startOfDay()->gt(Carbon::parse($rendezvous->reprogrammation_date_limite_reponse)->endOfDay())) {
            $rendezvous->update(['reprogrammation_statut' => 'EXPIREE']);

            throw new BusinessRuleException(
                __('messages.reprogramming.proposal_expired'),
                422,
                ['date_limite_reponse' => [__('messages.reprogramming.proposal_expired')]],
            );
        }

        $shouldNotifyConfirmation = false;

        DB::transaction(function () use ($rendezvous, $status, $chosenStart, &$shouldNotifyConfirmation) {
            if ($status === 'REFUSEE') {
                $rendezvous->update(['reprogrammation_statut' => 'REFUSEE']);

                return;
            }

            if (! $chosenStart) {
                throw new BusinessRuleException(
                    __('messages.reprogramming.chosen_date_required'),
                    422,
                    ['date_heure_choisie' => [__('messages.reprogramming.chosen_date_required')]],
                );
            }

            $dateDebut = Carbon::parse($chosenStart);
            $dateFin = $dateDebut->copy()->addMinutes($this->planningService->slotDurationMinutes());

            if (! $this->planningService->isInsideBookingWindow($dateDebut, $dateFin)) {
                throw new BusinessRuleException(
                    __('messages.appointments.booking_window', [
                        'days' => $this->planningService->bookingWindowDays(),
                    ]),
                    422,
                    ['date_heure_choisie' => [__('messages.appointments.booking_window', [
                        'days' => $this->planningService->bookingWindowDays(),
                    ])]],
                );
            }

            if (! $this->planningService->isWorkingSlot($dateDebut, $dateFin)) {
                throw new BusinessRuleException(
                    __('messages.appointments.outside_hours'),
                    422,
                    ['date_heure_choisie' => [__('messages.appointments.outside_hours')]],
                );
            }

            if ($this->patientAlreadyBookedThatDay($rendezvous->patient_id, $dateDebut, $rendezvous->id)) {
                throw new BusinessRuleException(
                    __('messages.appointments.already_booked_today'),
                    409,
                    ['date_heure_choisie' => [__('messages.appointments.already_booked_today')]],
                );
            }

            if ($this->hasAppointmentConflict($rendezvous->medecin_id, $dateDebut, $dateFin, $rendezvous->id)
                || $this->hasBlockedSlotConflict($rendezvous->medecin_id, $dateDebut, $dateFin)) {
                throw new BusinessRuleException(
                    __('messages.appointments.doctor_slot_taken'),
                    409,
                    ['date_heure_choisie' => [__('messages.appointments.doctor_slot_taken')]],
                );
            }

            $nextStatus = (! $this->planningService->paymentRequired() || $rendezvous->paiement_statut === 'PAYE')
                ? 'CONFIRME'
                : 'DEMANDE';

            // Acceptation : on reutilise le meme RDV et on applique le creneau choisi par le patient.
            $rendezvous->update([
                'date_debut' => $dateDebut,
                'date_fin' => $dateFin,
                'statut' => $nextStatus,
                'presence_statut' => 'PREVU',
                'reprogrammation_statut' => 'ACCEPTEE',
                'reprogrammation_date_heure_choisie' => $dateDebut,
            ]);

            $shouldNotifyConfirmation = $nextStatus === 'CONFIRME';
        });

        $rendezvous->load(['patient', 'medecin', 'avis']);

        if ($shouldNotifyConfirmation) {
            $this->notificationService->sendForEvent($rendezvous, 'CONFIRMATION_RDV');
        }

        return $rendezvous->refresh()->load(['patient', 'medecin', 'avis']);
    }

    private function resolvePatientForBooking(?int $patientId): ?Patient
    {
        return $patientId ? Patient::query()->find($patientId) : null;
    }

    /**
     * Informe le patient qu'il doit choisir lui-meme un nouveau creneau.
     * Le cabinet ne propose plus de date exacte, il fixe seulement une limite de reponse.
     */
    private function createReprogrammingRequest(Rendezvous $rendezvous): void
    {
        if (! $rendezvous->medecin_id) {
            return;
        }

        if ($rendezvous->reprogrammation_statut === 'EN_ATTENTE') {
            return;
        }

        $rendezvous->update([
            'reprogrammation_statut' => 'EN_ATTENTE',
            'reprogrammation_date_limite_reponse' => Carbon::today()->addDays($this->planningService->reprogrammingResponseDays()),
            'reprogrammation_date_heure_choisie' => null,
        ]);
    }

    private function canAccessAppointment(User $actor, Rendezvous $rendezvous): bool
    {
        return in_array($actor->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    private function patientAlreadyBookedThatDay(int $patientId, Carbon $dateDebut, ?int $ignoreId = null): bool
    {
        return Rendezvous::query()
            ->where('patient_id', $patientId)
            ->whereDate('date_debut', $dateDebut->toDateString())
            ->where('statut', '!=', 'ANNULE')
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function hasAppointmentConflict(int $medecinId, Carbon $dateDebut, Carbon $dateFin, ?int $ignoreId = null): bool
    {
        return Rendezvous::query()
            ->where('medecin_id', $medecinId)
            ->where('statut', '!=', 'ANNULE')
            ->where('date_debut', '<', $dateFin)
            ->where('date_fin', '>', $dateDebut)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function hasBlockedSlotConflict(int $medecinId, Carbon $dateDebut, Carbon $dateFin): bool
    {
        return Indisponibilite::query()
            ->where('medecin_id', $medecinId)
            ->where('date_debut', '<', $dateFin)
            ->where('date_fin', '>', $dateDebut)
            ->exists();
    }

    private function resolveSlotState(
        Carbon $slotStart,
        Carbon $slotEnd,
        Carbon $windowStart,
        Carbon $windowEnd,
        Collection $appointments,
        Collection $blockedSlots,
        bool $hasMedecin,
    ): array {
        if (! $hasMedecin) {
            return ['closed', __('messages.appointments.labels.doctor_unavailable')];
        }

        $now = Carbon::now();

        if ($slotStart->lt($now->copy()->startOfDay())
            || ($slotStart->isSameDay($now) && $slotStart->lessThanOrEqualTo($now))) {
            return ['past', __('messages.appointments.labels.past')];
        }

        if (! $slotStart->betweenIncluded($windowStart, $windowEnd)) {
            return ['out_of_window', __('messages.appointments.labels.outside_window')];
        }

        if (! $this->planningService->isWorkingSlot($slotStart, $slotEnd)) {
            return ['closed', __('messages.appointments.labels.office_closed')];
        }

        if ($this->collectionOverlaps($blockedSlots, $slotStart, $slotEnd)) {
            return ['blocked', __('messages.appointments.labels.blocked')];
        }

        $appointment = $this->collectionOverlaps($appointments, $slotStart, $slotEnd, true);

        if ($appointment) {
            return ['reserved', __('messages.appointments.labels.reserved')];
        }

        return ['available', __('messages.appointments.labels.available')];
    }

    private function collectionOverlaps(
        Collection $items,
        Carbon $slotStart,
        Carbon $slotEnd,
        bool $returnItem = false,
    ) {
        $match = $items->first(function ($item) use ($slotStart, $slotEnd) {
            $start = Carbon::parse($item->date_debut);
            $end = Carbon::parse($item->date_fin);

            return $start->lt($slotEnd) && $end->gt($slotStart);
        });

        return $returnItem ? $match : (bool) $match;
    }

    private function formatMonthLabel(Carbon $date): string
    {
        return __('messages.calendar.months.'.$date->month).' '.$date->year;
    }

    private function formatDayShort(Carbon $date): string
    {
        return __('messages.calendar.days_short.'.$date->dayOfWeek).' '.$date->format('d');
    }

    private function formatDayFull(Carbon $date): string
    {
        return __('messages.calendar.days_long.'.$date->dayOfWeek)
            .' '
            .$date->format('d')
            .' '
            .__('messages.calendar.months.'.$date->month);
    }

    private function resolveDaySummaryState(array $counts): string
    {
        return match (true) {
            $counts['available'] > 0 => 'available',
            $counts['reserved'] > 0 => 'reserved',
            $counts['blocked'] > 0 => 'blocked',
            $counts['past'] > 0 => 'past',
            default => 'closed',
        };
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
