<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthRegistrationOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_options_disable_single_roles_once_they_exist(): void
    {
        User::create([
            'name' => 'Docteur Test',
            'email' => 'medecin@example.com',
            'mot_de_passe_securise' => Hash::make('password'),
            'role' => 'MEDECIN',
        ]);

        User::create([
            'name' => 'Secretaire Test',
            'email' => 'secretaire@example.com',
            'mot_de_passe_securise' => Hash::make('password'),
            'role' => 'SECRETAIRE',
        ]);

        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->where('options.0.value', 'MEDECIN')
                ->where('options.0.disabled', true)
                ->where('options.1.value', 'SECRETAIRE')
                ->where('options.1.disabled', true)
            );
    }

    public function test_registration_rejects_patient_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sara Alaoui',
            'email' => 'sara@example.com',
            'telephone' => '0612345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'statut' => 'PATIENT',
        ]);

        $response->assertSessionHasErrors('statut');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'sara@example.com',
        ]);
    }

    public function test_registration_rejects_duplicate_internal_role(): void
    {
        User::create([
            'name' => 'Docteur Test',
            'email' => 'medecin@example.com',
            'mot_de_passe_securise' => Hash::make('password'),
            'role' => 'MEDECIN',
        ]);

        $response = $this->post('/register', [
            'name' => 'Autre Medecin',
            'email' => 'autre.medecin@example.com',
            'telephone' => '0611111111',
            'password' => 'password',
            'password_confirmation' => 'password',
            'statut' => 'MEDECIN',
        ]);

        $response->assertSessionHasErrors('statut');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'autre.medecin@example.com',
        ]);
    }

    public function test_internal_user_can_request_password_reset_link(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Secretaire Test',
            'email' => 'secretaire@example.com',
            'mot_de_passe_securise' => Hash::make('password'),
            'role' => 'SECRETAIRE',
        ]);

        $this->post('/forgot-password', [
            'email' => 'secretaire@example.com',
        ])->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_internal_user_can_reset_password_with_valid_token(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Medecin Test',
            'email' => 'medecin@example.com',
            'mot_de_passe_securise' => Hash::make('password'),
            'role' => 'MEDECIN',
        ]);

        $this->post('/forgot-password', [
            'email' => 'medecin@example.com',
        ])->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token) {
                $token = $notification->token;

                return true;
            }
        );

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'medecin@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/login');

        $this->assertTrue(
            Hash::check('new-password', $user->fresh()->mot_de_passe_securise)
        );
    }

    public function test_api_registration_options_route_is_not_registered(): void
    {
        $this->get('/api/register/options')->assertNotFound();
    }
}
