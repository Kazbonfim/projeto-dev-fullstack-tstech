<?php

declare(strict_types=1);

use App\Application\Services\AuditRecorder;
use App\Application\Services\ClienteService;
use App\Application\Services\PropostaService;
use App\Infrastructure\Repositories\ClienteRepository;
use App\Infrastructure\Repositories\IdempotencyKeyRepository;
use App\Infrastructure\Repositories\PropostaAuditoriaRepository;
use App\Infrastructure\Repositories\PropostaRepository;
use Psr\Container\ContainerInterface;

return [
    ClienteRepository::class => DI\autowire(ClienteRepository::class),
    PropostaRepository::class => DI\autowire(PropostaRepository::class),
    PropostaAuditoriaRepository::class => DI\autowire(PropostaAuditoriaRepository::class),
    IdempotencyKeyRepository::class => DI\autowire(IdempotencyKeyRepository::class),
    AuditRecorder::class => DI\autowire(AuditRecorder::class),
    ClienteService::class => DI\autowire(ClienteService::class),
    PropostaService::class => DI\autowire(PropostaService::class),
    'settings' => [
        'displayErrorDetails' => ($_ENV['APP_ENV'] ?? 'local') === 'local',
    ],
];
