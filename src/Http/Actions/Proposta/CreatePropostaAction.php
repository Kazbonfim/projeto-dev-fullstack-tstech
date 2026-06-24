<?php

declare(strict_types=1);

namespace App\Http\Actions\Proposta;

use App\Application\Services\PropostaService;
use App\Http\Middleware\IdempotencyMiddleware;
use App\Http\RequestHelper;
use App\Http\Responses\JsonResponse;
use App\Infrastructure\Repositories\IdempotencyKeyRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class CreatePropostaAction
{
    public function __construct(
        private readonly PropostaService $propostaService,
        private readonly IdempotencyKeyRepository $idempotencyRepository,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $middleware = new IdempotencyMiddleware($this->idempotencyRepository, 'propostas:create');

        return $middleware($request, fn (Request $req) => $this->execute($req, $response));
    }

    public function execute(Request $request, Response $response): Response
    {
        $proposta = $this->propostaService->create(
            RequestHelper::getBody($request),
            RequestHelper::getActor($request)
        );

        return JsonResponse::success(
            $response,
            $this->propostaService->toArray($proposta),
            201
        );
    }
}
