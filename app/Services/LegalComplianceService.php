<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class LegalComplianceService
{
    /** @return array<int,string> */
    public static function validateProduct(array $produto): array
    {
        $erros = [];
        $teto = max(0.0, (float) config('teto_encargos_mensal_percentual', '1'));
        $taxa = (float) ($produto['taxa_mensal'] ?? 0);
        $mora = (float) ($produto['juros_mora_mensal'] ?? 0);
        $multa = (float) ($produto['multa_percentual'] ?? 0);

        if ($taxa < 0 || $mora < 0 || $multa < 0) {
            $erros[] = 'Taxas não podem ser negativas.';
        }
        if ($taxa > $teto || $mora > $teto) {
            $erros[] = "Taxa mensal acima do teto parametrizado de {$teto}% ao mês.";
        }
        if ($multa > 2) {
            $erros[] = 'Multa não pode exceder 2% configurados para a modalidade.';
        }
        if (empty($produto['observacoes_juridicas'])) {
            $erros[] = 'Informe o enquadramento jurídico da modalidade antes de validar.';
        }
        if ((int) ($produto['prazo_max'] ?? 0) < 1) {
            $erros[] = 'Prazo máximo inválido.';
        }
        return $erros;
    }

    public static function canOperate(array $produto): bool
    {
        return (int) ($produto['limite_legal_validado'] ?? 0) === 1
            && self::validateProduct($produto) === [];
    }
}
