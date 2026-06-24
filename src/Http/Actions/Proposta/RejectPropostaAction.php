<?php

declare(strict_types=1);

namespace App\Http\Actions\Proposta;

final class RejectPropostaAction extends StatusTransitionAction
{
    protected function action(): string
    {
        return 'reject';
    }
}
