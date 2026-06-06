<?php

namespace App\Policies;

use App\Models\User;

class NotificationSmsPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }
}
