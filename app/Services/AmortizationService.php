<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class AmortizationService
{
    /**
     * Simulação determinística. Todos os cálculos intermediários usam bcmath com 10 casas;
     * valores monetários são arredondados para 2 casas (PHP_ROUND_HALF_UP) apenas na saída.
     *
     * @return array{parcela:float,total:float,juros_total:float,tabela:array<int,array<string,mixed>>,base:float}
     */
    public static function simulate(
        float $principal,
        float $taxaMensalPercentual,
        int $parcelas,
        string $metodo = 'PRICE',
        string $frequencia = 'MENSAL',
        int $carenciaDias = 0,
        ?string $primeiroVencimento = null
    ): array {
        if ($principal <= 0 || $parcelas < 1) {
            throw new \InvalidArgumentException('Valor e quantidade de parcelas devem ser positivos.');
        }
        if (!in_array(strtoupper($metodo), ['PRICE', 'SAC', 'SIMPLES'], true)) {
            throw new \InvalidArgumentException('Método de amortização inválido.');
        }

        $metodo = strtoupper($metodo);
        $taxa = self::taxaPorPeriodo($taxaMensalPercentual, $frequencia);
        $base = $principal;

        if ($carenciaDias > 0 && bccomp($taxa, '0', 12) > 0) {
            $mesesCarencia = (float) $carenciaDias / 30;
            $jurosCarencia = (float) bcmul((string) $principal, bcmul($taxa, (string) $mesesCarencia, 12), 10);
            $base = MathService::roundMoney($principal + $jurosCarencia);
        }

        $firstDue = $primeiroVencimento ? new DateTimeImmutable($primeiroVencimento) : new DateTimeImmutable('today');
        if ($carenciaDias > 0) {
            $firstDue = $firstDue->modify('+' . $carenciaDias . ' days');
        }

        $rows = [];
        $saldo = $base;
        $total = 0.0;
        $jurosTotal = 0.0;

        for ($i = 1; $i <= $parcelas; $i++) {
            $juros = (float) bcmul((string) $saldo, $taxa, 10);
            if ($metodo === 'SAC') {
                $amortizacao = $base / $parcelas;
                $prestacao = $amortizacao + $juros;
            } elseif ($metodo === 'SIMPLES') {
                $jurosPeriodo = (float) bcmul((string) $principal, $taxa, 10);
                $juros = $jurosPeriodo;
                $prestacao = ($principal + $jurosPeriodo * $parcelas) / $parcelas;
                $amortizacao = $prestacao - $juros;
            } else {
                if (bccomp($taxa, '0', 12) === 0) {
                    $prestacao = $base / $parcelas;
                } else {
                    $fator = bcsub('1', bcdiv('1', bcpow(bcadd('1', $taxa, 12), (string) $parcelas, 12), 12), 12);
                    $prestacao = (float) bcmul((string) $base, bcdiv($taxa, $fator, 12), 10);
                }
                $amortizacao = $prestacao - $juros;
            }

            if ($i === $parcelas) {
                $amortizacao = $saldo;
                $prestacao = $amortizacao + $juros;
            }

            $amortizacao = MathService::roundMoney($amortizacao);
            $juros = MathService::roundMoney($juros);
            $prestacao = MathService::roundMoney($prestacao);
            if ($i === $parcelas) {
                $prestacao = MathService::roundMoney($amortizacao + $juros);
            }

            $saldo = MathService::roundMoney(max(0, $saldo - $amortizacao));
            $total = MathService::roundMoney($total + $prestacao);
            $jurosTotal = MathService::roundMoney($jurosTotal + $juros);

            $rows[] = [
                'numero' => $i,
                'vencimento' => self::addFrequency($firstDue, $i - 1, $frequencia)->format('Y-m-d'),
                'principal' => $amortizacao,
                'juros' => $juros,
                'valor' => $prestacao,
                'saldo' => $saldo,
            ];
        }

        return [
            'parcela' => $rows[0]['valor'] ?? 0.0,
            'total' => $total,
            'juros_total' => $jurosTotal,
            'tabela' => $rows,
            'base' => $base,
        ];
    }

    public static function addFrequency(DateTimeImmutable $first, int $offset, string $frequencia): DateTimeImmutable
    {
        if ($offset === 0) {
            return $first;
        }
        return match (strtoupper($frequencia)) {
            'SEMANAL' => $first->modify('+' . ($offset * 7) . ' days'),
            'QUINZENAL' => $first->modify('+' . ($offset * 15) . ' days'),
            'BIMENSAL' => $first->modify('+' . ($offset * 2) . ' months'),
            'TRIMESTRAL' => $first->modify('+' . ($offset * 3) . ' months'),
            'SEMESTRAL' => $first->modify('+' . ($offset * 6) . ' months'),
            'ANUAL' => $first->modify('+' . $offset . ' years'),
            default => $first->modify('+' . $offset . ' months'),
        };
    }

    private static function taxaPorPeriodo(float $taxaMensalPercentual, string $frequencia): string
    {
        $periodosPorAno = match (strtoupper($frequencia)) {
            'SEMANAL' => 52,
            'QUINZENAL' => 24,
            'BIMENSAL' => 6,
            'TRIMESTRAL' => 4,
            'SEMESTRAL' => 2,
            'ANUAL' => 1,
            default => 12,
        };
        if ($periodosPorAno === 12 || $taxaMensalPercentual === 0.0) {
            return bcdiv((string) $taxaMensalPercentual, '100', 12);
        }
        $equivalente = pow(1 + $taxaMensalPercentual / 100, 12 / $periodosPorAno) - 1;
        return bcadd(number_format($equivalente, 12, '.', ''), '0', 12);
    }
}
