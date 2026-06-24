<?php

declare(strict_types=1);

namespace App\Http\Actions\Proposta;

final class CancelPropostaAction extends StatusTransitionAction
{
    protected function action(): string
    {
        return 'cancel';
    }
}
