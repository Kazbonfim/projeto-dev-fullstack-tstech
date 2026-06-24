<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/vendor/illuminate/support/helpers.php';

$capsule = new Capsule();
$capsule->addConnection(require $root . '/config/database.php');
$capsule->setAsGlobal();
$capsule->bootEloquent();

$dbPath = $root . '/database/database.sqlite';
if (!file_exists($dbPath)) {
    touch($dbPath);
}

$migrationsPath = $root . '/database/migrations';
$files = glob($migrationsPath . '/*.php');
sort($files);

foreach ($files as $file) {
    $migration = require $file;
    echo 'Running: ' . basename($file) . PHP_EOL;
    $migration['up']();
}

echo 'Migrations completed.' . PHP_EOL;
