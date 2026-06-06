<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte applicatif interne.
 *
 * Le modele final limite User aux acteurs internes : MEDECIN et SECRETAIRE.
 * Le patient est un dossier metier separe et ne possede pas de compte User.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'mot_de_passe_securise',
        'role',
    ];

    protected $hidden = [
        'mot_de_passe_securise',
        'remember_token',
    ];

    public function rendezvous()
    {
        return $this->hasMany(Rendezvous::class, 'medecin_id');
    }

    public function indisponibilites()
    {
        return $this->hasMany(Indisponibilite::class, 'medecin_id');
    }

    /**
     * Permet a l'authentification web Laravel d'utiliser la vraie colonne
     * de mot de passe du projet.
     */
    public function getAuthPassword(): string
    {
        return $this->mot_de_passe_securise;
    }
}
