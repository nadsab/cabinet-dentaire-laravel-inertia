<?php

namespace App\Services;

use App\Models\Rendezvous;
use Carbon\Carbon;

class RendezvousNotificationContentService
{
    public function __construct(
        private readonly CabinetPlanningService $planningService,
    ) {}

    /**
     * Construit une seule source de verite pour les notifications.
     * Le mail et le SMS partagent le meme fond metier, seul le format change.
     */
    public function build(Rendezvous $rendezvous, string $evenement): array
    {
        $date = Carbon::parse($rendezvous->date_debut)->format('d/m/Y a H:i');
        $base = $this->baseContent($evenement);
        $cabinetName = $this->planningService->cabinetName();
        $statut = __('messages.status.appointment.'.$rendezvous->statut);
        $paiement = __('messages.status.payment.'.$rendezvous->paiement_statut);
        $presence = __('messages.status.presence.'.$rendezvous->presence_statut);
        $refundAmount = (float) $rendezvous->montant_acompte_rembourse;
        $refund = $refundAmount > 0 ? number_format($refundAmount, 2, '.', ' ').' DH' : null;
        $reprogrammingDeadline = $rendezvous->reprogrammation_date_limite_reponse
            ? Carbon::parse($rendezvous->reprogrammation_date_limite_reponse)->format('d/m/Y')
            : null;
        $sms = sprintf(
            '%s: %s %s: %s. %s: %s. %s: %s. %s: %s.',
            $cabinetName,
            $base['sms_prefix'],
            __('messages.notifications.mail.appointment_date'),
            $date,
            __('messages.notifications.mail.current_status'),
            $statut,
            __('messages.notifications.mail.payment'),
            $paiement,
            __('messages.notifications.mail.presence'),
            $presence,
        );

        if ($refund) {
            $sms .= ' '.__('messages.notifications.mail.deposit_refund')." {$refund}.";
        }

        if ($reprogrammingDeadline) {
            $sms .= ' '.__('messages.notifications.mail.reprogramming_deadline')." {$reprogrammingDeadline}.";
        }

        return [
            'event' => $evenement,
            'subject' => $base['subject'],
            'headline' => $base['headline'],
            'intro' => $base['intro'],
            'footer' => $base['footer'],
            'date' => $date,
            'statut' => $statut,
            'paiement' => $paiement,
            'presence' => $presence,
            'reduction' => $rendezvous->reduction_appliquee,
            'refund' => $refund,
            'reprogramming_deadline' => $reprogrammingDeadline,
            'motif' => $rendezvous->motif,
            'sms' => $sms,
        ];
    }

    /**
     * Texte de base par evenement pour garder des messages coherents
     * dans tout le projet.
     */
    private function baseContent(string $evenement): array
    {
        $key = match ($evenement) {
            'NOUVELLE_DEMANDE',
            'CONFIRMATION_RDV',
            'REFUS_RDV',
            'ANNULATION_RDV',
            'RAPPEL_RDV' => $evenement,
            default => 'DEFAULT',
        };

        return [
            'subject' => __("messages.notifications.events.{$key}.subject"),
            'headline' => __("messages.notifications.events.{$key}.headline"),
            'intro' => __("messages.notifications.events.{$key}.intro"),
            'footer' => __("messages.notifications.events.{$key}.footer"),
            'sms_prefix' => __("messages.notifications.events.{$key}.sms_prefix"),
        ];
    }
}
