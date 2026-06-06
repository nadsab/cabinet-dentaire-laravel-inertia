<?php

namespace App\Services;

use App\Mail\RendezvousMail;
use App\Models\Rendezvous;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Orchestrateur de communication autour des rendez-vous.
 *
 * Le SMS est journalise en base, tandis que l'email est envoye directement
 * sans table dediee, conformement au diagramme UML.
 */
class RendezvousNotificationService
{
    public function __construct(
        private readonly SmsNotificationService $smsNotificationService,
        private readonly RendezvousNotificationContentService $contentService,
        private readonly CabinetPlanningService $planningService,
    ) {}

    /**
     * Point d'entree unique pour toutes les notifications liees a un rendez-vous.
     * Meme information metier, mais envoyee en version email + SMS.
     */
    public function sendForEvent(Rendezvous $rendezvous, string $evenement): void
    {
        $rendezvous->loadMissing(['patient', 'medecin', 'avis']);

        // Le rappel 24h n'est comptabilise que si le SMS a bien ete journalise.
        if ($evenement === 'RAPPEL_RDV') {
            $smsNotification = $this->smsNotificationService->sendReminder($rendezvous);

            if ($smsNotification) {
                $this->sendEmail($rendezvous, $evenement);
            }

            return;
        }

        $this->smsNotificationService->sendStatusNotification($rendezvous, $evenement);
        $this->sendEmail($rendezvous, $evenement);
    }

    /**
     * Parcourir les rendez-vous confirmes a venir pour declencher les rappels.
     */
    public function sendUpcomingReminderNotifications(?Carbon $from = null, ?Carbon $to = null): int
    {
        $windowStart = ($from ?? now())->copy();
        $windowEnd = ($to ?? now()->addDay())->copy();

        $appointments = Rendezvous::query()
            ->with('patient')
            ->where('statut', 'CONFIRME')
            ->where('date_debut', '>=', $windowStart)
            ->where('date_debut', '<=', $windowEnd)
            ->orderBy('date_debut')
            ->get();

        $sentCount = 0;

        foreach ($appointments as $appointment) {
            $smsNotification = $this->smsNotificationService->sendReminder($appointment);

            if (! $smsNotification) {
                continue;
            }

            $this->sendEmail($appointment, 'RAPPEL_RDV');
            $sentCount++;
        }

        return $sentCount;
    }

    /**
     * Les emails ne sont pas journalises en base.
     * On les envoie directement a partir du contenu centralise.
     */
    private function sendEmail(Rendezvous $rendezvous, string $evenement): void
    {
        if (! $rendezvous->patient?->email) {
            return;
        }

        $notification = $this->contentService->build($rendezvous, $evenement);
        $cabinet = $this->planningService->mailIdentityPayload();

        Mail::to($rendezvous->patient->email)
            ->send(new RendezvousMail($rendezvous, $notification, $cabinet));
    }
}
