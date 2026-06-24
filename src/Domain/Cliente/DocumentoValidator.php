<?php

declare(strict_types=1);

namespace App\Domain\Cliente;

use App\Domain\Exceptions\ValidationException;

final class DocumentoValidator
{
    public function validate(string $documento): string
    {
        $digits = preg_replace('/\D/', '', $documento) ?? '';

        if (strlen($digits) === 11) {
            if (!$this->isValidCpf($digits)) {
                throw new ValidationException('Dados inválidos', [
                    ['field' => 'documento', 'message' => 'CPF inválido'],
                ]);
            }

            return $digits;
        }

        if (strlen($digits) === 14) {
            if (!$this->isValidCnpj($digits)) {
                throw new ValidationException('Dados inválidos', [
                    ['field' => 'documento', 'message' => 'CNPJ inválido'],
                ]);
            }

            return $digits;
        }

        throw new ValidationException('Dados inválidos', [
            ['field' => 'documento', 'message' => 'Documento deve ser CPF (11 dígitos) ou CNPJ (14 dígitos)'],
        ]);
    }

    private function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    private function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $cnpj[$i] * $weights1[$i];
        }
        $digit1 = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);
        if ((int) $cnpj[12] !== $digit1) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int) $cnpj[$i] * $weights2[$i];
        }
        $digit2 = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);

        return (int) $cnpj[13] === $digit2;
    }
}
