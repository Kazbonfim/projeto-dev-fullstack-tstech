<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class ValidationException extends DomainException
{
    public function __construct(string $message = 'Dados inválidos', array $details = [])
    {
        parent::__construct('VALIDATION_ERROR', $message, 422, $details);
    }
}
