<?php

namespace App\Policies;

use App\Models\Ordonnance;
use App\Models\User;

class OrdonnancePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function create(User $user): bool
    {
        return $user->role === 'MEDECIN';
    }

    public function viewPdf(User $user, Ordonnance $ordonnance): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function update(User $user, Ordonnance $ordonnance): bool
    {
        return $user->role === 'MEDECIN';
    }

    public function delete(User $user, Ordonnance $ordonnance): bool
    {
        return $user->role === 'MEDECIN';
    }
}
