<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class NotFoundException extends DomainException
{
    public function __construct(string $message = 'Recurso não encontrado')
    {
        parent::__construct('NOT_FOUND', $message, 404);
    }
}
