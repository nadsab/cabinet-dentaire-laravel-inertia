<?php

namespace App\Services;

use App\Models\Indisponibilite;
use App\Models\NotificationSms;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Facade applicative pour l'administration du cabinet.
 *
 * Elle regroupe les actions staff autour des indisponibilites, des parametres
 * du planning et de l'historique des notifications SMS.
 */
class CabinetAdministrationService
{
    public function __construct(
        private readonly CabinetPlanningService $planningService,
    ) {}

    public function listBlockedSlots(): Collection
    {
        return Indisponibilite::query()
            ->select(['id', 'medecin_id', 'date_debut', 'date_fin', 'raison'])
            ->with('medecin:id,name')
            ->orderBy('date_debut')
            ->get();
    }

    public function createBlockedSlot(array $data): Indisponibilite
    {
        $payload = [
            ...$data,
            'medecin_id' => $data['medecin_id'] ?? User::query()->where('role', 'MEDECIN')->value('id'),
        ];

        return Indisponibilite::query()->create($payload)->load('medecin');
    }

    public function deleteBlockedSlot(Indisponibilite $indisponibilite): void
    {
        $indisponibilite->delete();
    }

    public function planningSettings(): array
    {
        return $this->planningService->settingsPayload();
    }

    public function updatePlanningSettings(array $data): array
    {
        return $this->planningService->updateSettings($data);
    }

    public function recentSmsHistory(int $limit = 20): Collection
    {
        return NotificationSms::query()
            ->select([
                'id',
                'patient_id',
                'rendezvous_id',
                'telephone_destinataire',
                'type_notification',
                'contenu',
                'statut_envoi',
                'envoye_le',
            ])
            ->with([
                'patient:id,nom,prenom',
                'rendezvous:id,date_debut,statut',
            ])
            ->latest('envoye_le')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
