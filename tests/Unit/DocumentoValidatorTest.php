<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Cliente\DocumentoValidator;
use App\Domain\Exceptions\ValidationException;
use App\Domain\Proposta\PropostaStatus;
use App\Domain\Proposta\PropostaStatusMachine;
use PHPUnit\Framework\TestCase;

final class DocumentoValidatorTest extends TestCase
{
    private DocumentoValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new DocumentoValidator();
    }

    public function testValidaCpfCorreto(): void
    {
        $this->assertSame('52998224725', $this->validator->validate('529.982.247-25'));
    }

    public function testRejeitaCpfInvalido(): void
    {
        $this->expectException(ValidationException::class);
        $this->validator->validate('111.111.111-11');
    }

    public function testValidaCnpjCorreto(): void
    {
        $this->assertSame('11222333000181', $this->validator->validate('11.222.333/0001-81'));
    }
}
