<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

return [
    'up' => function (): void {
        Capsule::schema()->create('proposta_auditorias', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('proposta_id');
            $table->string('actor');
            $table->string('evento');
            $table->text('payload');
            $table->timestamp('created_at');

            $table->foreign('proposta_id')->references('id')->on('propostas');
            $table->index('proposta_id');
        });
    },
    'down' => function (): void {
        Capsule::schema()->dropIfExists('proposta_auditorias');
    },
];
