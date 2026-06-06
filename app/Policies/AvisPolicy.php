<?php

namespace App\Policies;

use App\Models\Avis;
use App\Models\User;

class AvisPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function moderate(User $user, Avis $avis): bool
    {
        return $user->role === 'SECRETAIRE';
    }
}
