<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

return [
    'up' => function (): void {
        Capsule::schema()->create('propostas', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id');
            $table->string('produto');
            $table->decimal('valor_mensal', 12, 2);
            $table->string('status');
            $table->string('origem');
            $table->unsignedInteger('versao')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('cliente_id')->references('id')->on('clientes');
            $table->index('cliente_id');
            $table->index('status');
            $table->index('deleted_at');
            $table->index(['status', 'created_at']);
        });
    },
    'down' => function (): void {
        Capsule::schema()->dropIfExists('propostas');
    },
];
