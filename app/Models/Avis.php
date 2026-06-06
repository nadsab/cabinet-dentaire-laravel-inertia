<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Avis depose par un patient apres consultation.
 *
 * Il reste en attente tant que la secretaire ne l'a pas modere.
 */
class Avis extends Model
{
    // Avis laisse par un patient apres une consultation realisee.
    protected $fillable = [
        'patient_id',
        'rendezvous_id',
        'note',
        'commentaire',
        'statut',
        'motif_moderation',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function rendezvous()
    {
        return $this->belongsTo(Rendezvous::class);
    }
}
