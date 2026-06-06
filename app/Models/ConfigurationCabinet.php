<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuration metier unique du cabinet.
 *
 * Le champ JSON porte les regles modifiables depuis les espaces internes.
 */
class ConfigurationCabinet extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'configuration',
        'date_modification',
    ];

    protected $casts = [
        'configuration' => 'array',
        'date_modification' => 'datetime',
    ];
}
