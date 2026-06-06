<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Entite centrale du flux patient.
 *
 * Elle relie patient, user medecin, paiement simplifie, presence, reduction,
 * notifications, avis et donnees de reprogrammation.
 */
class Rendezvous extends Model
{
    protected $table = 'rendezvous';

    // Alias ajoutes pour que le front puisse lire statut_paiement et statut_presence
    // de maniere explicite meme si la colonne d'origine existe deja.
    protected $appends = [
        'statut_paiement',
        'statut_presence',
    ];

    protected $fillable = [
        'patient_id',
        'medecin_id',
        'date_debut',
        'date_fin',
        'statut',
        'paiement_statut',
        'montant_acompte',
        'date_paiement',
        'mode_paiement',
        'montant_acompte_rembourse',
        'date_remboursement_acompte',
        'mode_remboursement_acompte',
        'presence_statut',
        'reduction_appliquee',
        'motif',
        'reprogrammation_statut',
        'reprogrammation_date_limite_reponse',
        'reprogrammation_date_heure_choisie',
    ];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin' => 'datetime',
        'date_paiement' => 'datetime',
        'date_remboursement_acompte' => 'datetime',
        'reduction_appliquee' => 'decimal:2',
        'montant_acompte' => 'decimal:2',
        'montant_acompte_rembourse' => 'decimal:2',
        'reprogrammation_date_limite_reponse' => 'date',
        'reprogrammation_date_heure_choisie' => 'datetime',
    ];

    // ----- Relations du flux rendez-vous -----

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medecin()
    {
        return $this->belongsTo(User::class, 'medecin_id');
    }

    public function historiqueSoin()
    {
        return $this->hasOne(HistoriqueSoin::class);
    }

    public function ordonnance()
    {
        return $this->hasOne(Ordonnance::class);
    }

    public function avis()
    {
        return $this->hasOne(Avis::class);
    }

    public function notificationsSms()
    {
        return $this->hasMany(NotificationSms::class);
    }

    // Accesseurs utilises par le front React pour garder des noms lisibles.
    public function getStatutPaiementAttribute(): ?string
    {
        return $this->attributes['paiement_statut'] ?? null;
    }

    public function getStatutPresenceAttribute(): ?string
    {
        return $this->attributes['presence_statut'] ?? null;
    }
}
