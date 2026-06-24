<?php

declare(strict_types=1);

namespace App\Http\Actions\Proposta;

use App\Application\Services\PropostaService;
use App\Http\RequestHelper;
use App\Http\Responses\JsonResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class PatchPropostaAction
{
    public function __construct(private readonly PropostaService $propostaService)
    {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $proposta = $this->propostaService->patch(
            (int) $args['id'],
            RequestHelper::getBody($request),
            RequestHelper::getActor($request)
        );

        return JsonResponse::success($response, $this->propostaService->toArray($proposta));
    }
}
