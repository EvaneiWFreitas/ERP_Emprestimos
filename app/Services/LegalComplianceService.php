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
        $tetoMora = max(0.0, (float) config('teto_encargos_mensal_percentual', '1'));
        $taxa = (float) ($produto['taxa_mensal'] ?? 0);
        $anual = (float) ($produto['taxa_anual'] ?? 0);
        $mora = (float) ($produto['juros_mora_mensal'] ?? 0);
        $multa = (float) ($produto['multa_percentual'] ?? 0);

        if ($taxa < 0 || $anual < 0 || $mora < 0 || $multa < 0) {
            $erros[] = 'Taxas não podem ser negativas.';
        }
        if ($mora > $tetoMora) {
            $erros[] = "Juros de mora acima do teto parametrizado de {$tetoMora}% ao mês.";
        }
        if ($taxa > 0 && $anual <= 0) {
            $erros[] = 'Informe a taxa anual equivalente para garantir transparência contratual.';
        }
        if ($taxa > 0 && $anual > 0) {
            $equivalente = (pow(1 + $taxa / 100, 12) - 1) * 100;
            if (abs($equivalente - $anual) > 1.0) {
                $erros[] = 'A taxa anual informada não corresponde ao equivalente da taxa mensal.';
            }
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
