<?php

namespace App\Services;

use App\Models\NotificationSms;
use App\Models\Rendezvous;

/**
 * Service de notification SMS simulee.
 *
 * Dans ce projet l'envoi externe n'est pas appele : on garde une trace dans
 * notifications_sms pour prouver le flow de communication.
 */
class SmsNotificationService
{
    public function __construct(
        private readonly RendezvousNotificationContentService $contentService,
    ) {}

    /**
     * Enregistrer un SMS de statut pour un rendez-vous.
     * Ici l'envoi est simule : on journalise le message dans la base.
     */
    public function sendStatusNotification(Rendezvous $rendezvous, string $evenement = 'STATUT_RDV'): ?NotificationSms
    {
        $patient = $rendezvous->patient;

        if (! $patient || blank($patient->telephone)) {
            return null;
        }

        return NotificationSms::create([
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'telephone_destinataire' => $patient->telephone,
            'type_notification' => $evenement,
            'contenu' => $this->contentService->build($rendezvous, $evenement)['sms'],
            'statut_envoi' => 'SIMULE',
            'envoye_le' => now(),
        ]);
    }

    /**
     * Enregistrer un rappel SMS 24h une seule fois par rendez-vous.
     */
    public function sendReminder(Rendezvous $rendezvous): ?NotificationSms
    {
        $patient = $rendezvous->patient;

        if (! $patient || blank($patient->telephone)) {
            return null;
        }

        $existing = NotificationSms::query()
            ->where('rendezvous_id', $rendezvous->id)
            ->where('type_notification', 'RAPPEL_RDV')
            ->first();

        if ($existing) {
            return null;
        }

        return NotificationSms::create([
            'patient_id' => $patient->id,
            'rendezvous_id' => $rendezvous->id,
            'telephone_destinataire' => $patient->telephone,
            'type_notification' => 'RAPPEL_RDV',
            'contenu' => $this->contentService->build($rendezvous, 'RAPPEL_RDV')['sms'],
            'statut_envoi' => 'SIMULE',
            'envoye_le' => now(),
        ]);
    }
}
