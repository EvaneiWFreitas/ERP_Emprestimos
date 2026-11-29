<?php

declare(strict_types=1);

namespace App\Services;

final class DocumentValidator
{
    public static function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    public static function validarCpf(string $cpf): bool
    {
        $cpf = self::onlyDigits($cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * ($t + 1 - $i);
            }
            $digit = ($sum * 10) % 11;
            if ($digit === 10) {
                $digit = 0;
            }
            if ($digit !== (int) $cpf[$t]) {
                return false;
            }
        }
        return true;
    }

    public static function validarCnpj(string $cnpj): bool
    {
        $cnpj = self::onlyDigits($cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 7, 8, 9, 2, 3, 4, 5, 6, 7, 8, 9];
        $sum1 = 0;
        $sum2 = 0;
        for ($j = 0; $j < 12; $j++) {
            $sum1 += (int) $cnpj[$j] * $weights1[$j];
            $sum2 += (int) $cnpj[$j] * $weights2[$j];
        }
        $digit1 = ($sum1 % 11) < 2 ? 0 : 11 - ($sum1 % 11);
        $sum2 += $digit1 * $weights2[11];
        $digit2 = ($sum2 % 11) < 2 ? 0 : 11 - ($sum2 % 11);

        return $digit1 === (int) $cnpj[12] && $digit2 === (int) $cnpj[13];
    }

    public static function validarDocumento(string $tipo, string $documento): bool
    {
        return $tipo === 'PJ' ? self::validarCnpj($documento) : self::validarCpf($documento);
    }

    public static function formatar(string $documento): string
    {
        $digits = self::onlyDigits($documento);
        if (strlen($digits) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits) ?? $digits;
        }
        if (strlen($digits) === 14) {
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits) ?? $digits;
        }
        return $documento;
    }
}
