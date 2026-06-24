<?php

declare(strict_types=1);

return [
    'driver' => $_ENV['DB_CONNECTION'] ?? 'sqlite',
    'database' => $_ENV['DB_DATABASE'] ?? __DIR__ . '/../database/database.sqlite',
    'prefix' => '',
    'foreign_key_constraints' => true,
];
