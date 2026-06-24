<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exceptions\UnprocessableException;
use App\Domain\Proposta\PropostaStatus;
use App\Domain\Proposta\PropostaStatusMachine;
use PHPUnit\Framework\TestCase;

final class PropostaStatusMachineTest extends TestCase
{
    private PropostaStatusMachine $machine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->machine = new PropostaStatusMachine();
    }

    public function testTransicaoValidaDraftParaSubmitted(): void
    {
        $next = $this->machine->transition('submit', PropostaStatus::DRAFT);
        $this->assertSame(PropostaStatus::SUBMITTED, $next);
    }

    public function testTransicaoInvalidaApprovedParaSubmit(): void
    {
        $this->expectException(UnprocessableException::class);
        $this->machine->transition('submit', PropostaStatus::APPROVED);
    }

    public function testEstadosFinaisSaoImutaveis(): void
    {
        foreach ([PropostaStatus::APPROVED, PropostaStatus::REJECTED, PropostaStatus::CANCELED] as $status) {
            $this->assertFalse($this->machine->canTransition('submit', $status));
            $this->assertFalse($this->machine->canTransition('approve', $status));
        }
    }
}
