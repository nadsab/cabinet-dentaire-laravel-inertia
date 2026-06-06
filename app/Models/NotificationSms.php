<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Journal des SMS prepares par le systeme.
 *
 * Les emails ne sont pas stockes ici : seul le canal SMS est persiste comme
 * historique consultable par le staff.
 */
class NotificationSms extends Model
{
    protected $table = 'notifications_sms';

    // Historique des SMS prepares par le systeme.
    protected $fillable = [
        'patient_id',
        'rendezvous_id',
        'telephone_destinataire',
        'type_notification',
        'contenu',
        'statut_envoi',
        'envoye_le',
    ];

    protected $casts = [
        'envoye_le' => 'datetime',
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
