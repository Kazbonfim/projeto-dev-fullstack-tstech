<?php

declare(strict_types=1);

namespace App\Http\Actions\Cliente;

use App\Application\Services\ClienteService;
use App\Http\Responses\JsonResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class GetClienteAction
{
    public function __construct(private readonly ClienteService $clienteService)
    {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $cliente = $this->clienteService->getById((int) $args['id']);

        return JsonResponse::success($response, [
            'id' => $cliente->id,
            'nome' => $cliente->nome,
            'email' => $cliente->email,
            'documento' => $cliente->documento,
            'created_at' => $cliente->created_at?->toIso8601String(),
            'updated_at' => $cliente->updated_at?->toIso8601String(),
        ]);
    }
}
