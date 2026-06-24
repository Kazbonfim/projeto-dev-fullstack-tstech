<?php

declare(strict_types=1);

use App\Domain\Proposta\PropostaOrigem;
use App\Domain\Proposta\PropostaStatus;
use App\Infrastructure\Models\Cliente;
use App\Infrastructure\Models\Proposta;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/vendor/illuminate/support/helpers.php';

$capsule = new \Illuminate\Database\Capsule\Manager();
$capsule->addConnection(require $root . '/config/database.php');
$capsule->setAsGlobal();
$capsule->bootEloquent();

if (Cliente::query()->count() > 0) {
    echo 'Seed já executado. Pulando.' . PHP_EOL;
    exit(0);
}

$clientes = [
    Cliente::query()->create([
        'nome' => 'João Silva',
        'email' => 'joao.silva@example.com',
        'documento' => '52998224725',
    ]),
    Cliente::query()->create([
        'nome' => 'Empresa ABC Ltda',
        'email' => 'contato@empresaabc.com',
        'documento' => '11222333000181',
    ]),
];

$produtos = ['Plano Básico', 'Plano Pro', 'Plano Enterprise'];
$origens = [PropostaOrigem::APP->value, PropostaOrigem::SITE->value, PropostaOrigem::API->value];
$statuses = [
    PropostaStatus::DRAFT->value,
    PropostaStatus::SUBMITTED->value,
    PropostaStatus::APPROVED->value,
];

foreach (range(1, 25) as $i) {
    Proposta::query()->create([
        'cliente_id' => $clientes[$i % 2]->id,
        'produto' => $produtos[$i % 3],
        'valor_mensal' => 99.90 + ($i * 10),
        'status' => $statuses[$i % 3],
        'origem' => $origens[$i % 3],
        'versao' => 1,
    ]);
}

echo 'Seed completed: 2 clientes, 25 propostas.' . PHP_EOL;
