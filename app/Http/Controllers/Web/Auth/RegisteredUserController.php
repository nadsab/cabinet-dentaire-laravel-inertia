<?php

namespace App\Http\Controllers\Web\Auth;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Concerns\InteractsWithBusinessExceptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Services\AuthService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    use InteractsWithBusinessExceptions;

    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'options' => $this->authService->registrationOptions()['options'],
        ]);
    }

    public function store(RegisterUserRequest $request)
    {
        try {
            $payload = $this->authService->register($request->validated());
            $user = $payload['user']->fresh();

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('dashboard');
        } catch (BusinessRuleException $exception) {
            $this->throwValidationFromBusinessRule($exception);
        }
    }
}
