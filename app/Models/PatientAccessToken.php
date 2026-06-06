<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientAccessToken extends Model
{
    public const TYPE_APPOINTMENTS = 'appointments_access';

    public const TYPE_CARE_HISTORY = 'care_history_access';

    public const TYPE_PRESCRIPTION = 'prescription_download';

    public const TYPE_REVIEW = 'review_submission';

    public const TYPES = [
        self::TYPE_APPOINTMENTS,
        self::TYPE_CARE_HISTORY,
        self::TYPE_PRESCRIPTION,
        self::TYPE_REVIEW,
    ];

    protected $fillable = [
        'patient_id',
        'token_hash',
        'type',
        'related_id',
        'expires_at',
        'used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
