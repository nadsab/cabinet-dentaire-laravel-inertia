<?php

namespace App\Policies;

use App\Models\HistoriqueSoin;
use App\Models\User;

class HistoriqueSoinPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function create(User $user): bool
    {
        return $user->role === 'MEDECIN';
    }

    public function update(User $user, HistoriqueSoin $historiqueSoin): bool
    {
        return $user->role === 'MEDECIN';
    }

    public function delete(User $user, HistoriqueSoin $historiqueSoin): bool
    {
        return $user->role === 'MEDECIN';
    }
}
