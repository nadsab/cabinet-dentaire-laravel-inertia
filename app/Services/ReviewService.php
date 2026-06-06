<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Avis;
use App\Models\Rendezvous;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service de gestion des avis patients.
 *
 * Le cabinet peut enregistrer un avis patient seulement apres une consultation
 * realisee. Le secretariat valide ou refuse ensuite l'avis.
 */
class ReviewService
{
    /**
     * Enregistrer un avis seulement si le rendez-vous est une consultation terminee.
     */
    public function createFor(array $data): Avis
    {
        $rendezvous = Rendezvous::query()->findOrFail($data['rendezvous_id']);

        if (
            $rendezvous->patient_id !== (int) $data['patient_id']
            || $rendezvous->statut !== 'CONFIRME'
            || $rendezvous->presence_statut !== 'PRESENT'
        ) {
            throw new BusinessRuleException(
                __('messages.reviews.only_after_consultation'),
                422,
                ['rendezvous_id' => [__('messages.reviews.only_after_consultation')]],
            );
        }

        if (Avis::query()->where('rendezvous_id', $rendezvous->id)->exists()) {
            throw new BusinessRuleException(
                __('messages.reviews.already_exists'),
                422,
                ['rendezvous_id' => [__('messages.reviews.already_exists')]],
            );
        }

        $avis = Avis::query()->create([
            'patient_id' => $data['patient_id'],
            'rendezvous_id' => $rendezvous->id,
            'note' => $data['note'],
            'commentaire' => $data['commentaire'],
            'statut' => 'EN_ATTENTE',
        ]);

        return $avis->load(['patient', 'rendezvous']);
    }

    public function moderate(Avis $avis, array $data): Avis
    {
        $avis->fill($data);
        $avis->save();

        return $avis->load(['patient', 'rendezvous']);
    }

    public function pendingReviews(int $limit = 10): Collection
    {
        return Avis::query()
            ->with(['patient', 'rendezvous'])
            ->where('statut', 'EN_ATTENTE')
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }
}
