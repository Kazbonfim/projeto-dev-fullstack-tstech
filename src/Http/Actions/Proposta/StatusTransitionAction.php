<?php

declare(strict_types=1);

namespace App\Http\Actions\Proposta;

use App\Application\Services\PropostaService;
use App\Http\RequestHelper;
use App\Http\Responses\JsonResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

abstract class StatusTransitionAction
{
    public function __construct(protected readonly PropostaService $propostaService)
    {
    }

    abstract protected function action(): string;

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $body = RequestHelper::getBody($request);
        $proposta = $this->propostaService->transition(
            (int) $args['id'],
            $this->action(),
            $body['actor'] ?? RequestHelper::getActor($request),
            isset($body['versao']) ? (int) $body['versao'] : null
        );

        return JsonResponse::success($response, $this->propostaService->toArray($proposta));
    }
}
