<?php

namespace App\Policies;

use App\Models\Rendezvous;
use App\Models\User;

class RendezvousPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function view(User $user, Rendezvous $rendezvous): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function cancel(User $user, Rendezvous $rendezvous): bool
    {
        return $this->view($user, $rendezvous);
    }

    public function updatePayment(User $user, Rendezvous $rendezvous): bool
    {
        return $this->view($user, $rendezvous);
    }

    public function updateStatus(User $user, Rendezvous $rendezvous): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function updatePresence(User $user, Rendezvous $rendezvous): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }

    public function viewDailyList(User $user): bool
    {
        return in_array($user->role, ['SECRETAIRE', 'MEDECIN'], true);
    }
}
