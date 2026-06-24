<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

return [
    'up' => function (): void {
        Capsule::schema()->create('idempotency_keys', function ($table) {
            $table->increments('id');
            $table->string('scope');
            $table->string('idempotency_key');
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status');
            $table->text('response_body');
            $table->timestamp('created_at');

            $table->unique(['scope', 'idempotency_key']);
        });
    },
    'down' => function (): void {
        Capsule::schema()->dropIfExists('idempotency_keys');
    },
];
