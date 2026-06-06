<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicDemoPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulaire' => trim((string) $this->input('titulaire')),
            'numero_carte' => preg_replace('/[\s-]+/', '', (string) $this->input('numero_carte')),
            'expiration' => trim((string) $this->input('expiration')),
            'cvc' => trim((string) $this->input('cvc')),
        ]);
    }

    public function rules(): array
    {
        return [
            'titulaire' => ['required', 'string', 'max:120'],
            'numero_carte' => ['required', 'digits_between:12,19'],
            'expiration' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
            'cvc' => ['required', 'digits_between:3,4'],
        ];
    }
}
