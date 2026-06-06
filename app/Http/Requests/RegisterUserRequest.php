<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'same:password_confirmation'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'statut' => ['required', Rule::in(['MEDECIN', 'SECRETAIRE'])],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('messages.auth.member_access_exists'),
        ];
    }
}
