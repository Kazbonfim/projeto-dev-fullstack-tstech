<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Infrastructure\Models\Proposta;
use Tests\TestCase;

final class PropostaTest extends TestCase
{
    public function testTransicaoValidaDeStatus(): void
    {
        $cliente = $this->createCliente();
        $proposta = $this->createProposta($cliente['id']);

        $submit = $this->request('POST', '/api/v1/propostas/' . $proposta['id'] . '/submit', [], [
            'Idempotency-Key' => uniqid('submit-', true),
        ]);
        $this->assertSame(200, $submit->getStatusCode());
        $submitted = $this->decodeResponse($submit);
        $this->assertSame('SUBMITTED', $submitted['status']);

        $approve = $this->request('POST', '/api/v1/propostas/' . $proposta['id'] . '/approve');
        $this->assertSame(200, $approve->getStatusCode());
        $approved = $this->decodeResponse($approve);
        $this->assertSame('APPROVED', $approved['status']);
    }

    public function testTransicaoInvalidaDeStatus(): void
    {
        $cliente = $this->createCliente();
        $proposta = $this->createProposta($cliente['id']);

        $this->request('POST', '/api/v1/propostas/' . $proposta['id'] . '/submit', [], [
            'Idempotency-Key' => uniqid('submit-', true),
        ]);
        $this->request('POST', '/api/v1/propostas/' . $proposta['id'] . '/approve');

        $response = $this->request('POST', '/api/v1/propostas/' . $proposta['id'] . '/submit', [], [
            'Idempotency-Key' => uniqid('submit2-', true),
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $body = $this->decodeResponse($response);
        $this->assertSame('UNPROCESSABLE', $body['error']['code']);
    }

    public function testIdempotenciaNaCriacao(): void
    {
        $cliente = $this->createCliente();
        $key = uniqid('idem-create-', true);

        $response1 = $this->request('POST', '/api/v1/propostas', [
            'cliente_id' => $cliente['id'],
            'produto' => 'Plano Idem',
            'valor_mensal' => 200.00,
            'origem' => 'API',
        ], ['Idempotency-Key' => $key]);

        $response2 = $this->request('POST', '/api/v1/propostas', [
            'cliente_id' => $cliente['id'],
            'produto' => 'Plano Idem',
            'valor_mensal' => 200.00,
            'origem' => 'API',
        ], ['Idempotency-Key' => $key]);

        $body1 = $this->decodeResponse($response1);
        $body2 = $this->decodeResponse($response2);

        $this->assertSame(201, $response1->getStatusCode());
        $this->assertSame(201, $response2->getStatusCode());
        $this->assertSame($body1['id'], $body2['id']);
        $this->assertSame(1, Proposta::query()->count());
    }

    public function testConflitoDeVersao(): void
    {
        $cliente = $this->createCliente();
        $proposta = $this->createProposta($cliente['id']);

        $response = $this->request('PATCH', '/api/v1/propostas/' . $proposta['id'], [
            'versao' => 99,
            'produto' => 'Plano Atualizado',
        ]);

        $this->assertSame(409, $response->getStatusCode());
        $body = $this->decodeResponse($response);
        $this->assertSame('VERSION_CONFLICT', $body['error']['code']);
    }

    public function testBuscaComFiltrosEPaginacao(): void
    {
        $cliente = $this->createCliente();

        foreach (range(1, 25) as $i) {
            $this->createProposta($cliente['id']);
        }

        $response = $this->request('GET', '/api/v1/propostas?status=DRAFT&per_page=10&page=1');
        $this->assertSame(200, $response->getStatusCode());

        $body = $this->decodeResponse($response);
        $this->assertCount(10, $body['data']);
        $this->assertSame(25, $body['meta']['total']);
        $this->assertSame(10, $body['meta']['per_page']);
        $this->assertSame(3, $body['meta']['last_page']);

        foreach ($body['data'] as $item) {
            $this->assertSame('DRAFT', $item['status']);
            $this->assertArrayHasKey('cliente', $item);
        }
    }
}
