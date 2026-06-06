<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Acte ou soin realise dans le dossier medical.
 *
 * Chaque ligne conserve le patient, le medecin, la dent concernee, le
 * rendez-vous associe et les informations de suivi utiles a la consultation.
 */
class HistoriqueSoin extends Model
{
    protected $table = 'historiques_soins';

    // Trace clinique d'un soin realise pour un patient.
    protected $fillable = [
        'patient_id',
        'medecin_id',
        'dent_id',
        'numero_dent',
        'rendezvous_id',
        'titre',
        'categorie_soin',
        'description',
        'date_soin',
        'montant',
        'reduction_appliquee',
    ];

    protected $casts = [
        'date_soin' => 'date',
        'montant' => 'decimal:2',
        'reduction_appliquee' => 'decimal:2',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medecin()
    {
        return $this->belongsTo(User::class, 'medecin_id');
    }

    public function dent()
    {
        return $this->belongsTo(Dent::class);
    }

    public function rendezvous()
    {
        return $this->belongsTo(Rendezvous::class);
    }
}
