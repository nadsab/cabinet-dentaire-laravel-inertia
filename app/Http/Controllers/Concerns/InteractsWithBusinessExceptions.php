<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\BusinessRuleException;
use Illuminate\Validation\ValidationException;

trait InteractsWithBusinessExceptions
{
    protected function throwValidationFromBusinessRule(BusinessRuleException $exception): never
    {
        throw ValidationException::withMessages($exception->errors());
    }
}
