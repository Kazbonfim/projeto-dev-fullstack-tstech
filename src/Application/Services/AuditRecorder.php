<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Proposta\AuditoriaEvento;
use App\Infrastructure\Repositories\PropostaAuditoriaRepository;
use Illuminate\Support\Carbon;

final class AuditRecorder
{
    public function __construct(
        private readonly PropostaAuditoriaRepository $auditoriaRepository,
    ) {
    }

    public function record(
        int $propostaId,
        string $actor,
        AuditoriaEvento $evento,
        array $payload
    ): void {
        $this->auditoriaRepository->create([
            'proposta_id' => $propostaId,
            'actor' => $actor,
            'evento' => $evento->value,
            'payload' => $payload,
            'created_at' => Carbon::now(),
        ]);
    }
}
