<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Exceptions\UnprocessableException;
use App\Domain\Exceptions\ValidationException;
use App\Domain\Proposta\AuditoriaEvento;
use App\Domain\Proposta\PropostaOrigem;
use App\Domain\Proposta\PropostaStatus;
use App\Domain\Proposta\PropostaStatusMachine;
use App\Infrastructure\Models\Proposta;
use App\Infrastructure\Repositories\ClienteRepository;
use App\Infrastructure\Repositories\PropostaAuditoriaRepository;
use App\Infrastructure\Repositories\PropostaRepository;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Carbon;
use Respect\Validation\Validator as v;

final class PropostaService
{
    private const SENSITIVE_FIELDS = ['produto', 'valor_mensal', 'cliente_id'];

    public function __construct(
        private readonly PropostaRepository $propostaRepository,
        private readonly ClienteRepository $clienteRepository,
        private readonly PropostaAuditoriaRepository $auditoriaRepository,
        private readonly AuditRecorder $auditRecorder,
        private readonly PropostaStatusMachine $statusMachine,
    ) {
    }

    public function create(array $data, string $actor): Proposta
    {
        $this->validateCreate($data);

        $this->clienteRepository->findById((int) $data['cliente_id']);

        return DB::connection()->transaction(function () use ($data, $actor) {
            $proposta = $this->propostaRepository->create([
                'cliente_id' => (int) $data['cliente_id'],
                'produto' => trim((string) $data['produto']),
                'valor_mensal' => (float) $data['valor_mensal'],
                'status' => PropostaStatus::DRAFT->value,
                'origem' => $data['origem'],
                'versao' => 1,
            ]);

            $this->auditRecorder->record(
                $proposta->id,
                $actor,
                AuditoriaEvento::CREATED,
                ['status' => PropostaStatus::DRAFT->value]
            );

            return $proposta->load('cliente');
        });
    }

    public function getById(int $id): Proposta
    {
        return $this->propostaRepository->findById($id, true);
    }

    public function patch(int $id, array $data, string $actor): Proposta
    {
        if (!isset($data['versao'])) {
            throw new ValidationException('Dados inválidos', [
                ['field' => 'versao', 'message' => 'Campo versao é obrigatório'],
            ]);
        }

        $proposta = $this->propostaRepository->findById($id);
        $status = PropostaStatus::from($proposta->status);

        if ($status !== PropostaStatus::DRAFT) {
            throw new UnprocessableException('Apenas propostas em DRAFT podem ser editadas');
        }

        $changes = [];
        $updateData = [];

        foreach (self::SENSITIVE_FIELDS as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $newValue = $field === 'cliente_id'
                ? (int) $data[$field]
                : ($field === 'valor_mensal' ? (float) $data[$field] : trim((string) $data[$field]));

            if ($field === 'cliente_id') {
                $this->clienteRepository->findById($newValue);
            }

            if ($field === 'valor_mensal' && $newValue <= 0) {
                throw new ValidationException('Dados inválidos', [
                    ['field' => 'valor_mensal', 'message' => 'Valor mensal deve ser maior que zero'],
                ]);
            }

            if ($field === 'produto' && $newValue === '') {
                throw new ValidationException('Dados inválidos', [
                    ['field' => 'produto', 'message' => 'Produto é obrigatório'],
                ]);
            }

            $oldValue = $proposta->{$field};
            if ($oldValue != $newValue) {
                $changes[$field] = ['from' => $oldValue, 'to' => $newValue];
                $updateData[$field] = $newValue;
            }
        }

        if ($changes === []) {
            return $proposta->load('cliente');
        }

        return DB::connection()->transaction(function () use ($proposta, $updateData, $data, $actor, $changes) {
            $updated = $this->propostaRepository->updateWithVersion(
                $proposta,
                $updateData,
                (int) $data['versao']
            );

            $this->auditRecorder->record(
                $updated->id,
                $actor,
                AuditoriaEvento::UPDATED_FIELDS,
                ['fields' => $changes]
            );

            return $updated->load('cliente');
        });
    }

    public function transition(int $id, string $action, string $actor, ?int $versao = null): Proposta
    {
        $proposta = $this->propostaRepository->findById($id);
        $currentStatus = PropostaStatus::from($proposta->status);
        $nextStatus = $this->statusMachine->transition($action, $currentStatus);

        $expectedVersion = $versao ?? $proposta->versao;

        return DB::connection()->transaction(function () use (
            $proposta,
            $action,
            $actor,
            $currentStatus,
            $nextStatus,
            $expectedVersion
        ) {
            $updateData = ['status' => $nextStatus->value];

            if ($action === 'cancel') {
                $updateData['deleted_at'] = Carbon::now();
            }

            $updated = $this->propostaRepository->updateWithVersion(
                $proposta,
                $updateData,
                $expectedVersion
            );

            $this->auditRecorder->record(
                $updated->id,
                $actor,
                AuditoriaEvento::STATUS_CHANGED,
                ['from' => $currentStatus->value, 'to' => $nextStatus->value, 'action' => $action]
            );

            if ($action === 'cancel') {
                $this->auditRecorder->record(
                    $updated->id,
                    $actor,
                    AuditoriaEvento::DELETED_LOGICAL,
                    ['deleted_at' => $updated->deleted_at?->toIso8601String()]
                );
            }

            return $updated->load('cliente');
        });
    }

    public function search(array $filters): array
    {
        $result = $this->propostaRepository->search($filters);

        return [
            'data' => $result['data']->map(fn (Proposta $p) => $this->toArray($p))->values()->all(),
            'meta' => $result['meta'],
        ];
    }

    public function getAuditoria(int $propostaId, array $query): array
    {
        $this->propostaRepository->findByIdIncludingTrashed($propostaId);

        $page = (int) ($query['page'] ?? 1);
        $perPage = (int) ($query['per_page'] ?? 15);

        $result = $this->auditoriaRepository->listByProposta($propostaId, $page, $perPage);

        return [
            'data' => $result['data']->map(fn ($a) => [
                'id' => $a->id,
                'proposta_id' => $a->proposta_id,
                'actor' => $a->actor,
                'evento' => $a->evento,
                'payload' => $a->payload,
                'created_at' => $a->created_at?->toIso8601String(),
            ])->values()->all(),
            'meta' => $result['meta'],
        ];
    }

    public function toArray(Proposta $proposta): array
    {
        $data = [
            'id' => $proposta->id,
            'cliente_id' => $proposta->cliente_id,
            'produto' => $proposta->produto,
            'valor_mensal' => $proposta->valor_mensal,
            'status' => $proposta->status,
            'origem' => $proposta->origem,
            'versao' => $proposta->versao,
            'created_at' => $proposta->created_at?->toIso8601String(),
            'updated_at' => $proposta->updated_at?->toIso8601String(),
            'deleted_at' => $proposta->deleted_at?->toIso8601String(),
        ];

        if ($proposta->relationLoaded('cliente') && $proposta->cliente !== null) {
            $data['cliente'] = [
                'id' => $proposta->cliente->id,
                'nome' => $proposta->cliente->nome,
                'email' => $proposta->cliente->email,
                'documento' => $proposta->cliente->documento,
            ];
        }

        return $data;
    }

    private function validateCreate(array $data): void
    {
        $details = [];

        if (!v::intVal()->positive()->validate($data['cliente_id'] ?? null)) {
            $details[] = ['field' => 'cliente_id', 'message' => 'cliente_id inválido'];
        }

        if (!v::stringType()->notEmpty()->validate($data['produto'] ?? null)) {
            $details[] = ['field' => 'produto', 'message' => 'Produto é obrigatório'];
        }

        if (!v::floatVal()->positive()->validate($data['valor_mensal'] ?? null)) {
            $details[] = ['field' => 'valor_mensal', 'message' => 'valor_mensal deve ser maior que zero'];
        }

        $origem = $data['origem'] ?? null;
        if (!in_array($origem, array_column(PropostaOrigem::cases(), 'value'), true)) {
            $details[] = ['field' => 'origem', 'message' => 'origem deve ser APP, SITE ou API'];
        }

        if ($details !== []) {
            throw new ValidationException('Dados inválidos', $details);
        }
    }
}
