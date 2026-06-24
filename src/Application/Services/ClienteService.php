<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Cliente\DocumentoValidator;
use App\Domain\Exceptions\ConflictException;
use App\Domain\Exceptions\ValidationException;
use App\Infrastructure\Models\Cliente;
use App\Infrastructure\Repositories\ClienteRepository;
use Respect\Validation\Validator as v;

final class ClienteService
{
    public function __construct(
        private readonly ClienteRepository $clienteRepository,
        private readonly DocumentoValidator $documentoValidator,
    ) {
    }

    public function create(array $data): Cliente
    {
        $this->validate($data);

        $documento = $this->documentoValidator->validate((string) $data['documento']);

        if ($this->clienteRepository->existsByEmail((string) $data['email'])) {
            throw new ConflictException(
                'CONFLICT',
                'Email já cadastrado',
                [['field' => 'email', 'message' => 'Email já cadastrado']]
            );
        }

        return $this->clienteRepository->create([
            'nome' => trim((string) $data['nome']),
            'email' => strtolower(trim((string) $data['email'])),
            'documento' => $documento,
        ]);
    }

    public function getById(int $id): Cliente
    {
        return $this->clienteRepository->findById($id);
    }

    private function validate(array $data): void
    {
        $details = [];

        if (!v::stringType()->notEmpty()->validate($data['nome'] ?? null)) {
            $details[] = ['field' => 'nome', 'message' => 'Nome é obrigatório'];
        }

        if (!v::email()->validate($data['email'] ?? null)) {
            $details[] = ['field' => 'email', 'message' => 'Email inválido'];
        }

        if (!v::stringType()->notEmpty()->validate($data['documento'] ?? null)) {
            $details[] = ['field' => 'documento', 'message' => 'Documento é obrigatório'];
        }

        if ($details !== []) {
            throw new ValidationException('Dados inválidos', $details);
        }
    }
}
