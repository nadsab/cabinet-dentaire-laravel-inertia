<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedInternalUser('medecin@example.com', 'Docteur Test', 'MEDECIN');
        $this->seedInternalUser('secretaire@example.com', 'Secretaire Test', 'SECRETAIRE');
    }

    private function seedInternalUser(string $email, string $name, string $role): void
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $payload = [
            'name' => $name,
            'role' => $role,
        ];

        if (! $user->exists) {
            $payload['mot_de_passe_securise'] = Hash::make('password');
            $payload['email_verified_at'] = now();
        }

        $user->forceFill($payload)->save();
    }
}
