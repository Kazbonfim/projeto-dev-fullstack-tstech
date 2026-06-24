<?php

declare(strict_types=1);

namespace Tests;

use DI\ContainerBuilder;
use Illuminate\Database\Capsule\Manager as Capsule;
use PHPUnit\Framework\TestCase as BaseTestCase;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

abstract class TestCase extends BaseTestCase
{
    protected App $app;
    protected Capsule $capsule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->capsule = new Capsule();
        $this->capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $this->capsule->setAsGlobal();
        $this->capsule->bootEloquent();

        $this->runMigrations();

        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions(dirname(__DIR__) . '/config/container.php');
        $container = $containerBuilder->build();

        AppFactory::setContainer($container);
        $this->app = AppFactory::create();

        $routes = require dirname(__DIR__) . '/config/routes.php';
        $routes($this->app);
    }

    protected function runMigrations(): void
    {
        $files = glob(dirname(__DIR__) . '/database/migrations/*.php');
        sort($files);

        foreach ($files as $file) {
            $migration = require $file;
            $migration['up']();
        }
    }

    protected function request(
        string $method,
        string $path,
        ?array $body = null,
        array $headers = []
    ): \Psr\Http\Message\ResponseInterface {
        $factory = new ServerRequestFactory();
        $request = $factory->createServerRequest($method, $path);

        if ($body !== null) {
            $json = json_encode($body);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody((new \Slim\Psr7\Factory\StreamFactory())->createStream($json));
        }

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $this->app->handle($request);
    }

    protected function decodeResponse(\Psr\Http\Message\ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function createCliente(): array
    {
        $response = $this->request('POST', '/api/v1/clientes', [
            'nome' => 'Maria Teste',
            'email' => 'maria' . uniqid() . '@test.com',
            'documento' => '52998224725',
        ]);

        return $this->decodeResponse($response);
    }

    protected function createProposta(int $clienteId, ?string $idempotencyKey = null): array
    {
        $headers = [];
        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        } else {
            $headers['Idempotency-Key'] = uniqid('idem-', true);
        }

        $response = $this->request('POST', '/api/v1/propostas', [
            'cliente_id' => $clienteId,
            'produto' => 'Plano Teste',
            'valor_mensal' => 150.00,
            'origem' => 'API',
        ], $headers);

        return $this->decodeResponse($response);
    }
}
