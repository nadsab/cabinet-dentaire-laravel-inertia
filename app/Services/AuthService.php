<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function registrationOptions(): array
    {
        $medecinExists = User::query()->where('role', 'MEDECIN')->exists();
        $secretaireExists = User::query()->where('role', 'SECRETAIRE')->exists();

        return [
            'options' => [
                [
                    'value' => 'MEDECIN',
                    'label' => __('messages.roles.MEDECIN'),
                    'disabled' => $medecinExists,
                ],
                [
                    'value' => 'SECRETAIRE',
                    'label' => __('messages.roles.SECRETAIRE'),
                    'disabled' => $secretaireExists,
                ],
            ],
        ];
    }

    public function register(array $data): array
    {
        $this->ensureUniqueSingleRole($data['statut']);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'mot_de_passe_securise' => Hash::make($data['password']),
            'role' => $data['statut'],
        ]);

        return [
            'user' => $user,
        ];
    }

    private function ensureUniqueSingleRole(string $role): void
    {
        if ($role === 'MEDECIN' && User::query()->where('role', 'MEDECIN')->exists()) {
            throw new BusinessRuleException(
                __('messages.auth.member_access_exists'),
                422,
                ['statut' => [__('messages.auth.member_access_exists')]],
            );
        }

        if ($role === 'SECRETAIRE' && User::query()->where('role', 'SECRETAIRE')->exists()) {
            throw new BusinessRuleException(
                __('messages.auth.member_access_exists'),
                422,
                ['statut' => [__('messages.auth.member_access_exists')]],
            );
        }
    }
}
