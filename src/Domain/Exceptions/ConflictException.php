<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class ConflictException extends DomainException
{
    public function __construct(string $code, string $message, array $details = [])
    {
        parent::__construct($code, $message, 409, $details);
    }
}
