<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Infrastructure\Models\PropostaAuditoria;

final class PropostaAuditoriaRepository
{
    public function create(array $data): PropostaAuditoria
    {
        return PropostaAuditoria::query()->create($data);
    }

    public function listByProposta(int $propostaId, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));

        $query = PropostaAuditoria::query()
            ->where('proposta_id', $propostaId)
            ->orderBy('created_at', 'asc');

        $total = (clone $query)->count();
        $items = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data' => $items,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage) ?: 1,
            ],
        ];
    }
}
