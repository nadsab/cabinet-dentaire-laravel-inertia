<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $isInternalAccount = User::query()
            ->where('email', $data['email'])
            ->whereIn('role', ['MEDECIN', 'SECRETAIRE'])
            ->exists();

        if (! $isInternalAccount) {
            return back()->with('success', __('messages.auth.reset_link_sent'));
        }

        Password::sendResetLink($data);

        return back()->with('success', __('messages.auth.reset_link_sent'));
    }
}
