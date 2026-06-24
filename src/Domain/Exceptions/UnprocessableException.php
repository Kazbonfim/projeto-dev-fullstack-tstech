<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class UnprocessableException extends DomainException
{
    public function __construct(string $message, array $details = [])
    {
        parent::__construct('UNPROCESSABLE', $message, 422, $details);
    }
}
