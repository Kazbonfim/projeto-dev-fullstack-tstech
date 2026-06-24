<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Exceptions\NotFoundException;
use App\Infrastructure\Models\Cliente;

final class ClienteRepository
{
    public function create(array $data): Cliente
    {
        return Cliente::query()->create($data);
    }

    public function findById(int $id): Cliente
    {
        $cliente = Cliente::query()->find($id);

        if ($cliente === null) {
            throw new NotFoundException('Cliente não encontrado');
        }

        return $cliente;
    }

    public function existsByEmail(string $email, ?int $exceptId = null): bool
    {
        $query = Cliente::query()->where('email', $email);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }
}
