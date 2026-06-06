<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Prescription emise par le medecin pour un patient.
 *
 * Le staff autorise peut la consulter, la telecharger ou l'imprimer.
 */
class Ordonnance extends Model
{
    // Prescription medicale produite par le medecin.
    protected $fillable = [
        'patient_id',
        'medecin_id',
        'rendezvous_id',
        'titre',
        'contenu',
        'date_prescription',
    ];

    protected $casts = [
        'date_prescription' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medecin()
    {
        return $this->belongsTo(User::class, 'medecin_id');
    }

    public function rendezvous()
    {
        return $this->belongsTo(Rendezvous::class);
    }
}
