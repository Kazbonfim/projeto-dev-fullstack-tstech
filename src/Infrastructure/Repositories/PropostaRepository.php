<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Exceptions\ConflictException;
use App\Domain\Exceptions\NotFoundException;
use App\Infrastructure\Models\Proposta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class PropostaRepository
{
    public function create(array $data): Proposta
    {
        return Proposta::query()->create($data);
    }

    public function findById(int $id, bool $withCliente = false): Proposta
    {
        return $this->findByIdInternal($id, $withCliente, false);
    }

    public function findByIdIncludingTrashed(int $id): Proposta
    {
        return $this->findByIdInternal($id, false, true);
    }

    private function findByIdInternal(int $id, bool $withCliente, bool $withTrashed): Proposta
    {
        $query = $withTrashed ? Proposta::withTrashed() : Proposta::query();

        if ($withCliente) {
            $query->with('cliente');
        }

        $proposta = $query->find($id);

        if ($proposta === null) {
            throw new NotFoundException('Proposta não encontrada');
        }

        return $proposta;
    }

    public function updateWithVersion(Proposta $proposta, array $data, int $expectedVersion): Proposta
    {
        $affected = Proposta::query()
            ->where('id', $proposta->id)
            ->where('versao', $expectedVersion)
            ->whereNull('deleted_at')
            ->update(array_merge($data, [
                'versao' => $expectedVersion + 1,
                'updated_at' => Carbon::now(),
            ]));

        if ($affected === 0) {
            throw new ConflictException(
                'VERSION_CONFLICT',
                'Conflito de versão: a proposta foi alterada por outra requisição'
            );
        }

        return $this->findById($proposta->id);
    }

    public function search(array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($filters['per_page'] ?? 15)));
        $sort = in_array($filters['sort'] ?? 'created_at', ['created_at', 'valor_mensal'], true)
            ? $filters['sort']
            : 'created_at';
        $order = strtolower($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = $this->applyFilters(Proposta::query()->with('cliente'), $filters);

        $total = (clone $query)->count();
        $items = $query
            ->orderBy($sort, $order)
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

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['cliente_id'])) {
            $query->where('cliente_id', (int) $filters['cliente_id']);
        }

        if (!empty($filters['origem'])) {
            $query->where('origem', $filters['origem']);
        }

        if (!empty($filters['produto'])) {
            $query->where('produto', 'like', '%' . $filters['produto'] . '%');
        }

        if (isset($filters['valor_min'])) {
            $query->where('valor_mensal', '>=', (float) $filters['valor_min']);
        }

        if (isset($filters['valor_max'])) {
            $query->where('valor_mensal', '<=', (float) $filters['valor_max']);
        }

        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', $filters['created_from']);
        }

        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', $filters['created_to']);
        }

        return $query;
    }
}
