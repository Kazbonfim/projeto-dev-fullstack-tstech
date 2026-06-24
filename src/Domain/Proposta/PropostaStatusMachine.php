<?php

declare(strict_types=1);

namespace App\Domain\Proposta;

use App\Domain\Exceptions\UnprocessableException;

final class PropostaStatusMachine
{
    private const TRANSITIONS = [
        'submit' => [
            PropostaStatus::DRAFT->value => PropostaStatus::SUBMITTED->value,
        ],
        'approve' => [
            PropostaStatus::SUBMITTED->value => PropostaStatus::APPROVED->value,
        ],
        'reject' => [
            PropostaStatus::SUBMITTED->value => PropostaStatus::REJECTED->value,
        ],
        'cancel' => [
            PropostaStatus::DRAFT->value => PropostaStatus::CANCELED->value,
            PropostaStatus::SUBMITTED->value => PropostaStatus::CANCELED->value,
        ],
    ];

    public function transition(string $action, PropostaStatus $current): PropostaStatus
    {
        $map = self::TRANSITIONS[$action] ?? null;

        if ($map === null) {
            throw new UnprocessableException("Ação de status inválida: {$action}");
        }

        $next = $map[$current->value] ?? null;

        if ($next === null) {
            throw new UnprocessableException(
                "Transição '{$action}' não permitida a partir do status '{$current->value}'"
            );
        }

        return PropostaStatus::from($next);
    }

    public function canTransition(string $action, PropostaStatus $current): bool
    {
        try {
            $this->transition($action, $current);
            return true;
        } catch (UnprocessableException) {
            return false;
        }
    }
}
