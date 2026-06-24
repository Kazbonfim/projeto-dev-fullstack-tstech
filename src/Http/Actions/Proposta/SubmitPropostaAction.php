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

final class SubmitPropostaAction
{
    public function __construct(
        private readonly PropostaService $propostaService,
        private readonly IdempotencyKeyRepository $idempotencyRepository,
    ) {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $middleware = new IdempotencyMiddleware(
            $this->idempotencyRepository,
            "propostas:submit:{$id}"
        );

        return $middleware($request, fn (Request $req) => $this->execute($req, $response, $id));
    }

    public function execute(Request $request, Response $response, int $id): Response
    {
        $body = RequestHelper::getBody($request);
        $proposta = $this->propostaService->transition(
            $id,
            'submit',
            RequestHelper::getActor($request),
            isset($body['versao']) ? (int) $body['versao'] : null
        );

        return JsonResponse::success(
            $response,
            $this->propostaService->toArray($proposta)
        );
    }
}
