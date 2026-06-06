<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Profil metier du patient.
 *
 * Il porte les donnees de contact, le compteur d'absences, l'etat de blocage
 * et toutes les relations vers le dossier medical et les rendez-vous.
 */
class Patient extends Model
{
    protected $fillable = [
        'nom',
        'prenom',
        'date_naissance',
        'telephone',
        'email',
        'adresse',
        'est_bloque',
        'nombre_absences',
        'motif_blocage',
        'source_blocage',
        'date_blocage',
        'date_deblocage',
        'debloque_par_user_id',
    ];

    protected $casts = [
        'date_naissance' => 'date',
        'est_bloque' => 'boolean',
        'date_blocage' => 'datetime',
        'date_deblocage' => 'datetime',
    ];

    // ----- Relations principales du dossier patient -----

    public function rendezvous()
    {
        return $this->hasMany(Rendezvous::class);
    }

    public function historiquesSoins()
    {
        return $this->hasMany(HistoriqueSoin::class);
    }

    public function dents()
    {
        return $this->hasMany(Dent::class);
    }

    public function ordonnances()
    {
        return $this->hasMany(Ordonnance::class);
    }

    public function debloquePar()
    {
        return $this->belongsTo(User::class, 'debloque_par_user_id');
    }

    public function avis()
    {
        return $this->hasMany(Avis::class);
    }

    public function notificationsSms()
    {
        return $this->hasMany(NotificationSms::class);
    }

    public function accessTokens()
    {
        return $this->hasMany(PatientAccessToken::class);
    }
}
