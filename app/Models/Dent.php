<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Dent rattachee au dossier d'un patient.
 *
 * Elle permet de structurer l'historique medical par numero de dent au lieu
 * d'avoir une simple liste globale de soins.
 */
class Dent extends Model
{
    protected $fillable = [
        'patient_id',
        'numero',
        'etat_actuel',
        'observation',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function historiquesSoins()
    {
        return $this->hasMany(HistoriqueSoin::class);
    }
}
