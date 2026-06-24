<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Exceptions\DomainException;
use App\Http\Responses\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

final class ErrorHandlerMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (DomainException $e) {
            return JsonResponse::error(
                $e->getErrorCode(),
                $e->getMessage(),
                $e->getStatusCode(),
                $e->getDetails()
            );
        } catch (Throwable $e) {
            $message = ($_ENV['APP_ENV'] ?? 'local') === 'local'
                ? $e->getMessage()
                : 'Erro interno do servidor';

            return JsonResponse::error('INTERNAL_ERROR', $message, 500);
        }
    }
}
