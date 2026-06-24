<?php

declare(strict_types=1);

use App\Http\Actions\Cliente\CreateClienteAction;
use App\Http\Actions\Cliente\GetClienteAction;
use App\Http\Actions\Proposta\ApprovePropostaAction;
use App\Http\Actions\Proposta\CancelPropostaAction;
use App\Http\Actions\Proposta\CreatePropostaAction;
use App\Http\Actions\Proposta\GetPropostaAction;
use App\Http\Actions\Proposta\GetPropostaAuditoriaAction;
use App\Http\Actions\Proposta\ListPropostasAction;
use App\Http\Actions\Proposta\PatchPropostaAction;
use App\Http\Actions\Proposta\RejectPropostaAction;
use App\Http\Actions\Proposta\SubmitPropostaAction;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Middleware\JsonBodyParserMiddleware;
use Slim\App;

return function (App $app): void {
    $app->add(ErrorHandlerMiddleware::class);
    $app->add(JsonBodyParserMiddleware::class);

    $app->group('/api/v1', function ($group) {
        $group->post('/clientes', CreateClienteAction::class);
        $group->get('/clientes/{id}', GetClienteAction::class);

        $group->post('/propostas', CreatePropostaAction::class);
        $group->get('/propostas', ListPropostasAction::class);
        $group->get('/propostas/{id}', GetPropostaAction::class);
        $group->patch('/propostas/{id}', PatchPropostaAction::class);
        $group->post('/propostas/{id}/submit', SubmitPropostaAction::class);
        $group->post('/propostas/{id}/approve', ApprovePropostaAction::class);
        $group->post('/propostas/{id}/reject', RejectPropostaAction::class);
        $group->post('/propostas/{id}/cancel', CancelPropostaAction::class);
        $group->get('/propostas/{id}/auditoria', GetPropostaAuditoriaAction::class);
    });
};
