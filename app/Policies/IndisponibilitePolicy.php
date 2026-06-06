<?php

namespace App\Policies;

use App\Models\Indisponibilite;
use App\Models\User;

class IndisponibilitePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function update(User $user, Indisponibilite $indisponibilite): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function delete(User $user, Indisponibilite $indisponibilite): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }
}
