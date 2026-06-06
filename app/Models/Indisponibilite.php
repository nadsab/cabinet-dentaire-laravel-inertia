<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Creneau bloque dans le planning.
 *
 * Une indisponibilite represente une exception cabinet ou medecin et empeche
 * la reservation sur la periode concernee.
 */
class Indisponibilite extends Model
{
    protected $table = 'indisponibilites';

    // Creneau bloque dans le planning du cabinet.
    protected $fillable = [
        'medecin_id',
        'date_debut',
        'date_fin',
        'raison',
    ];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin' => 'datetime',
    ];

    public function medecin()
    {
        return $this->belongsTo(User::class, 'medecin_id');
    }
}
