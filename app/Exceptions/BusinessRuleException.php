<?php

namespace App\Exceptions;

use RuntimeException;

class BusinessRuleException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $status = 422,
        private readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * Retourne des erreurs compatibles avec ValidationException.
     */
    public function errors(): array
    {
        if ($this->errors !== []) {
            return $this->errors;
        }

        return [
            'general' => [$this->getMessage()],
        ];
    }
}
