<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Exceptions\ConflictException;
use App\Domain\Exceptions\ValidationException;
use App\Http\Responses\JsonResponse;
use App\Infrastructure\Repositories\IdempotencyKeyRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Routing\RouteContext;

final class IdempotencyMiddleware
{
    public function __construct(
        private readonly IdempotencyKeyRepository $idempotencyRepository,
        private readonly string $scope,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        callable $handler
    ): ResponseInterface {
        $key = trim($request->getHeaderLine('Idempotency-Key'));

        if ($key === '') {
            throw new ValidationException('Dados inválidos', [
                ['field' => 'Idempotency-Key', 'message' => 'Header Idempotency-Key é obrigatório'],
            ]);
        }

        $requestHash = $this->buildRequestHash($request);
        $existing = $this->idempotencyRepository->findByScopeAndKey($this->scope, $key);

        if ($existing !== null) {
            if ($existing->request_hash !== $requestHash) {
                throw new ConflictException(
                    'IDEMPOTENCY_CONFLICT',
                    'Idempotency-Key já utilizada com payload diferente'
                );
            }

            $body = json_decode($existing->response_body, true);
            return JsonResponse::success(
                new \Slim\Psr7\Response($existing->response_status),
                $body,
                $existing->response_status
            );
        }

        $response = $handler($request);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $responseBody = (string) $response->getBody();
            $this->idempotencyRepository->store(
                $this->scope,
                $key,
                $requestHash,
                $response->getStatusCode(),
                $responseBody
            );
            $response->getBody()->rewind();
        }

        return $response;
    }

    private function buildRequestHash(ServerRequestInterface $request): string
    {
        $route = RouteContext::fromRequest($request)->getRoute();
        $routePattern = $route?->getPattern() ?? '';
        $body = $request->getParsedBody();
        $bodyJson = is_array($body) ? json_encode($body) : '';

        return hash('sha256', $request->getMethod() . $routePattern . $bodyJson);
    }
}
