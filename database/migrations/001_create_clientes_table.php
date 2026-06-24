<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

return [
    'up' => function (): void {
        Capsule::schema()->create('clientes', function ($table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('email')->unique();
            $table->string('documento', 14);
            $table->timestamps();

            $table->index('documento');
        });
    },
    'down' => function (): void {
        Capsule::schema()->dropIfExists('clientes');
    },
];
