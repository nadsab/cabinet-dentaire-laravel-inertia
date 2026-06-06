<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Avis;
use App\Models\NotificationSms;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\PatientAccessToken;
use App\Models\Rendezvous;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

class PatientAccessService
{
    private const ACCESS_LINK_MINUTES = 30;

    private const DOWNLOAD_LINK_MINUTES = 30;

    private const REVIEW_LINK_DAYS = 7;

    public function __construct(
        private readonly CabinetPlanningService $planningService,
    ) {}

    public function requestAccess(string $type, string $identifier, ?string $dateNaissance = null): array
    {
        if (! in_array($type, [PatientAccessToken::TYPE_APPOINTMENTS, PatientAccessToken::TYPE_CARE_HISTORY], true)) {
            throw new BusinessRuleException(__('messages.patient_access.invalid_type'), 422, [
                'type' => [__('messages.patient_access.invalid_type')],
            ]);
        }

        $patient = $this->findPatientForPublicAccess($identifier, $dateNaissance);

        return $this->issueToken(
            patient: $patient,
            type: $type,
            expiresAt: now()->addMinutes(self::ACCESS_LINK_MINUTES),
            notificationType: $type === PatientAccessToken::TYPE_APPOINTMENTS
                ? 'ACCES_RDV_PATIENT'
                : 'ACCES_HISTORIQUE_PATIENT',
        );
    }

    public function issuePrescriptionLink(Ordonnance $ordonnance): array
    {
        $ordonnance->loadMissing('patient');

        return $this->issueToken(
            patient: $ordonnance->patient,
            type: PatientAccessToken::TYPE_PRESCRIPTION,
            relatedId: $ordonnance->id,
            expiresAt: now()->addMinutes(self::DOWNLOAD_LINK_MINUTES),
            notificationType: 'LIEN_ORDONNANCE',
        );
    }

    public function issueReviewLink(Rendezvous $rendezvous): ?array
    {
        $rendezvous->loadMissing(['patient', 'avis']);

        if ($rendezvous->presence_statut !== 'PRESENT' || $rendezvous->avis || Avis::query()->where('rendezvous_id', $rendezvous->id)->exists()) {
            return null;
        }

        return $this->issueToken(
            patient: $rendezvous->patient,
            type: PatientAccessToken::TYPE_REVIEW,
            relatedId: $rendezvous->id,
            expiresAt: now()->addDays(self::REVIEW_LINK_DAYS),
            notificationType: 'LIEN_AVIS_PATIENT',
        );
    }

    public function resolve(string $plainToken, ?string $expectedType = null, ?int $relatedId = null): PatientAccessToken
    {
        $accessToken = PatientAccessToken::query()
            ->with('patient')
            ->where('token_hash', $this->hash($plainToken))
            ->first();

        if (! $accessToken) {
            throw new BusinessRuleException(__('messages.patient_access.invalid_link'), 403, [
                'token' => [__('messages.patient_access.invalid_link')],
            ]);
        }

        if ($expectedType && $accessToken->type !== $expectedType) {
            throw new BusinessRuleException(__('messages.patient_access.wrong_action'), 403, [
                'token' => [__('messages.patient_access.wrong_action')],
            ]);
        }

        if ($relatedId !== null && (int) $accessToken->related_id !== $relatedId) {
            throw new BusinessRuleException(__('messages.patient_access.wrong_resource'), 403, [
                'token' => [__('messages.patient_access.wrong_resource')],
            ]);
        }

        if ($accessToken->expires_at->isPast()) {
            throw new BusinessRuleException(__('messages.patient_access.expired'), 410, [
                'token' => [__('messages.patient_access.expired')],
            ]);
        }

        if ($accessToken->used_at) {
            throw new BusinessRuleException(__('messages.patient_access.used'), 410, [
                'token' => [__('messages.patient_access.used')],
            ]);
        }

        return $accessToken;
    }

    public function markUsed(PatientAccessToken $accessToken): void
    {
        $accessToken->forceFill(['used_at' => now()])->save();
    }

    public function linkFor(PatientAccessToken $accessToken, string $plainToken): string
    {
        return match ($accessToken->type) {
            PatientAccessToken::TYPE_PRESCRIPTION => route('patient.prescriptions.download', [
                'ordonnance' => $accessToken->related_id,
                'token' => $plainToken,
            ]),
            PatientAccessToken::TYPE_REVIEW => route('patient.reviews.create', [
                'token' => $plainToken,
            ]),
            default => route('patient.access.show', [
                'token' => $plainToken,
            ]),
        };
    }

    private function issueToken(
        Patient $patient,
        string $type,
        ?int $relatedId = null,
        ?CarbonInterface $expiresAt = null,
        ?string $notificationType = null,
    ): array {
        $this->invalidatePreviousTokens($patient, $type, $relatedId);

        $plainToken = Str::random(64);
        $accessToken = PatientAccessToken::query()->create([
            'patient_id' => $patient->id,
            'token_hash' => $this->hash($plainToken),
            'type' => $type,
            'related_id' => $relatedId,
            'expires_at' => $expiresAt ?? now()->addMinutes(self::ACCESS_LINK_MINUTES),
        ]);

        $url = $this->linkFor($accessToken, $plainToken);

        if ($notificationType) {
            $this->journalizePatientLink($patient, $notificationType, $url, $relatedId);
        }

        return [
            'token' => $plainToken,
            'access_token' => $accessToken,
            'url' => $url,
        ];
    }

    private function findPatientForPublicAccess(string $identifier, ?string $dateNaissance): Patient
    {
        $identifier = trim($identifier);
        $email = Str::lower($identifier);
        $compactPhone = preg_replace('/\s+/', '', $identifier);

        $patient = Patient::query()
            ->where('email', $email)
            ->orWhere('telephone', $identifier)
            ->orWhere('telephone', $compactPhone)
            ->first();

        if (! $patient) {
            throw new BusinessRuleException(__('messages.patient_access.verification_mismatch'), 422, [
                'identifier' => [__('messages.patient_access.verification_mismatch')],
            ]);
        }

        if ($patient->date_naissance) {
            if (blank($dateNaissance)) {
                throw new BusinessRuleException(__('messages.patient_access.birth_required'), 422, [
                    'date_naissance' => [__('messages.patient_access.birth_required')],
                ]);
            }

            if (! $patient->date_naissance->isSameDay($dateNaissance)) {
                throw new BusinessRuleException(__('messages.patient_access.verification_mismatch'), 422, [
                    'date_naissance' => [__('messages.patient_access.verification_mismatch')],
                ]);
            }
        }

        return $patient;
    }

    private function invalidatePreviousTokens(Patient $patient, string $type, ?int $relatedId): void
    {
        PatientAccessToken::query()
            ->where('patient_id', $patient->id)
            ->where('type', $type)
            ->when($relatedId === null, fn ($query) => $query->whereNull('related_id'))
            ->when($relatedId !== null, fn ($query) => $query->where('related_id', $relatedId))
            ->whereNull('used_at')
            ->update(['used_at' => now()]);
    }

    private function journalizePatientLink(Patient $patient, string $type, string $url, ?int $relatedId = null): void
    {
        if (blank($patient->telephone)) {
            return;
        }

        NotificationSms::query()->create([
            'patient_id' => $patient->id,
            'rendezvous_id' => $this->rendezvousIdForNotification($type, $relatedId),
            'telephone_destinataire' => $patient->telephone,
            'type_notification' => $type,
            'contenu' => "{$this->planningService->cabinetName()}: lien securise temporaire: {$url}",
            'statut_envoi' => 'SIMULE',
            'envoye_le' => now(),
        ]);
    }

    private function rendezvousIdForNotification(string $type, ?int $relatedId): ?int
    {
        if ($type === 'LIEN_AVIS_PATIENT') {
            return $relatedId;
        }

        if ($type !== 'LIEN_ORDONNANCE' || ! $relatedId) {
            return null;
        }

        return Ordonnance::query()->whereKey($relatedId)->value('rendezvous_id');
    }

    private function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
