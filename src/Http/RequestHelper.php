<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ServerRequestInterface;

final class RequestHelper
{
    public static function getActor(ServerRequestInterface $request): string
    {
        $actor = trim($request->getHeaderLine('X-Actor'));
        return $actor !== '' ? $actor : 'system';
    }

    public static function getBody(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();
        return is_array($body) ? $body : [];
    }
}
