<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isInternalAccount = User::query()
            ->where('email', $data['email'])
            ->whereIn('role', ['MEDECIN', 'SECRETAIRE'])
            ->exists();

        if (! $isInternalAccount) {
            return back()
                ->withErrors(['email' => __('messages.auth.reset_link_invalid')])
                ->onlyInput('email');
        }

        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                $user->forceFill([
                    'mot_de_passe_securise' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return to_route('login')->with('success', __('messages.auth.password_reset_done'));
        }

        return back()
            ->withErrors(['email' => __('messages.auth.reset_link_invalid')])
            ->onlyInput('email');
    }
}
