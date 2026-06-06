<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function view(User $user, Patient $patient): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->view($user, $patient);
    }

    public function delete(User $user, Patient $patient): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }
}
