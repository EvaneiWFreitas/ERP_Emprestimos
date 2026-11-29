<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use DateTimeImmutable;

final class LateFeeService
{
    /**
     * Calcula encargos por atraso conforme parâmetros do produto e limites legais parametrizados.
     * Se o produto não foi validado juridicamente, nenhum encargo é aplicado e a memória registra o motivo.
     *
     * @return array{dias:int,juros:float,multa:float,total:float,aplicavel:bool,memoria:string}
     */
    public static function calculate(
        float $valorPrincipalAberto,
        string $vencimento,
        string $dataReferencia,
        array $produto
    ): array {
        $due = new DateTimeImmutable($vencimento);
        $ref = new DateTimeImmutable($dataReferencia);
        $dias = max(0, (int) $due->diff($ref)->format('%r%a'));

        $mora = (float) ($produto['juros_mora_mensal'] ?? 0);
        $multaPercentual = (float) ($produto['multa_percentual'] ?? 0);
        $teto = max(0.0, (float) config('teto_encargos_mensal_percentual', '1'));
        $proporcional = (int) config('proporcionalidade_diaria', '1') === 1;

        if ($dias === 0) {
            return self::result(0, 0.0, 0.0, 'Sem atraso na data de referência.');
        }
        if ((int) ($produto['limite_legal_validado'] ?? 0) !== 1) {
            return self::result($dias, 0.0, 0.0, 'Produto sem validação jurídica: encargos não aplicados automaticamente.');
        }
        if (LegalComplianceService::validateProduct($produto) !== []) {
            return self::result($dias, 0.0, 0.0, 'Parâmetros fora dos limites permitidos: encargos não aplicados.');
        }

        $meses = $proporcional ? $dias / 30 : floor($dias / 30);
        $taxaMoraEfetiva = min($mora, $teto);
        $juros = (float) bcmul(
            (string) $valorPrincipalAberto,
            bcmul(bcdiv((string) $taxaMoraEfetiva, '100', 12), (string) $meses, 12),
            10
        );
        $multa = $multaPercentual > 0
            ? (float) bcmul((string) $valorPrincipalAberto, bcdiv((string) min($multaPercentual, 2), '100', 12), 10)
            : 0.0;

        if (!$proporcional && $meses < 1) {
            $juros = 0.0;
        }

        $memoria = sprintf(
            'Base R$ %s; vencimento %s; referência %s; %d dias; mora %s%% a.m. (teto %s%%); proporcionalidade diária: %s; multa %s%% (teto 2%%). Juros = base × taxa × meses; multa = base × percentual.',
            MathService::money($valorPrincipalAberto),
            $due->format('d/m/Y'),
            $ref->format('d/m/Y'),
            $dias,
            number_format($taxaMoraEfetiva, 4, ',', '.'),
            number_format($teto, 4, ',', '.'),
            $proporcional ? 'sim (/30)' : 'não (meses inteiros)',
            number_format(min($multaPercentual, 2), 4, ',', '.')
        );

        return self::result($dias, MathService::roundMoney($juros), MathService::roundMoney($multa), $memoria);
    }

    /**
     * Persiste, no máximo uma vez por origem, o total de encargos calculados.
     * Usa colunas dedicadas quando existirem; caso contrário registra a origem no memorando.
     *
     * @param array{dias?:int,juros?:float,multa?:float,memoria?:string} $calculo
     * @param array{parcela_id?:int,pagamento_id?:int,cobranca_id?:int,base_calculo?:float,dias_atraso?:int,competencia?:string} $contexto
     */
    public static function registrarEncargos(array $calculo, array $contexto): void
    {
        $juros = MathService::roundMoney(max(0, (float) ($calculo['juros'] ?? 0)));
        $multa = MathService::roundMoney(max(0, (float) ($calculo['multa'] ?? 0)));
        $total = MathService::roundMoney($juros + $multa);
        $parcelaId = (int) ($contexto['parcela_id'] ?? 0);
        if ($total <= 0 || $parcelaId <= 0) {
            return;
        }

        $pagamentoId = (int) ($contexto['pagamento_id'] ?? 0);
        $cobrancaId = (int) ($contexto['cobranca_id'] ?? 0);
        if (($pagamentoId > 0) === ($cobrancaId > 0)) {
            return;
        }
        if ($pagamentoId > 0) {
            $chave = 'pagamento_id';
            $origemId = $pagamentoId;
            $modulo = 'pagamentos';
        } elseif ($cobrancaId > 0) {
            $chave = 'cobranca_id';
            $origemId = $cobrancaId;
            $modulo = 'cobrancas';
        } else {
            return;
        }

        $competencia = (string) ($contexto['competencia'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $competencia)) {
            $competencia = date('Y-m-d');
        }
        $base = MathService::roundMoney(max(0, (float) ($contexto['base_calculo'] ?? 0)));
        $taxa = $base > 0 ? (float) number_format($total / $base * 100, 5, '.', '') : 0.0;
        $token = sprintf('[origem:%s:%d]', $chave, $origemId);
        $memorando = trim(
            (string) ($calculo['memoria'] ?? '')
            . ' | Juros: ' . MathService::money($juros)
            . '; Multa: ' . MathService::money($multa)
            . '; Total: ' . MathService::money($total)
        );

        Database::transaction(function () use (
            $calculo,
            $contexto,
            $parcelaId,
            $pagamentoId,
            $cobrancaId,
            $chave,
            $origemId,
            $modulo,
            $competencia,
            $base,
            $taxa,
            $total,
            $token,
            $memorando
        ): void {
            $colunas = self::colunasEncargos();
            $usaColunaOrigem = in_array($chave, $colunas, true);
            $usaEstorno = in_array('estornado', $colunas, true);
            $itens = [
                ['tipo' => 'JUROS_MORA', 'valor' => $juros],
                ['tipo' => 'MULTA', 'valor' => $multa],
            ];

            foreach ($itens as $item) {
                if ($item['valor'] <= 0) {
                    continue;
                }
                $itemToken = $token . ':' . $item['tipo'];
                if ($usaColunaOrigem) {
                    $sql = "SELECT COUNT(*) FROM encargos WHERE {$chave} = ? AND tipo = ?";
                    $params = [$origemId, $item['tipo']];
                    if ($usaEstorno) {
                        $sql .= ' AND estornado = 0';
                    }
                    $existe = (int) Database::scalar($sql, $params);
                } else {
                    $existe = (int) Database::scalar('SELECT COUNT(*) FROM encargos WHERE memorando_calculo LIKE ?', ['%' . $itemToken . '%']);
                }
                if ($existe > 0) {
                    continue;
                }

                $campos = ['parcela_id', 'tipo', 'base_calculo', 'taxa', 'dias_atraso', 'valor', 'memorando_calculo', 'competencia', 'usuario_id'];
                $valores = [
                    $parcelaId,
                    $item['tipo'],
                    $base,
                    MathService::roundMoney($base > 0 ? $item['valor'] / $base * 100 : 0),
                    max(0, (int) ($contexto['dias_atraso'] ?? $calculo['dias'] ?? 0)),
                    $item['valor'],
                    $usaColunaOrigem ? $memorando : $memorando . ' ' . $itemToken,
                    $competencia,
                    Auth::id(),
                ];
                if ($usaColunaOrigem) {
                    $campos[] = $chave;
                    $valores[] = $origemId;
                }

                Database::query(
                    'INSERT INTO encargos (' . implode(', ', $campos) . ', created_at) VALUES ('
                    . implode(', ', array_fill(0, count($valores), '?')) . ', NOW())',
                    $valores
                );
                $encargoId = (int) Database::pdo()->lastInsertId();
                Audit::registrar('criar', $modulo, 'encargos', $encargoId, [
                    'origem' => $chave,
                    'origem_id' => $origemId,
                    'parcela_id' => $parcelaId,
                    'tipo' => $item['tipo'],
                    'valor' => $item['valor'],
                ]);
            }
        });
    }

    /** @return array<int,string> */
    private static function colunasEncargos(): array
    {
        static $colunas = null;
        if ($colunas === null) {
            $rows = Database::fetchAll(
                "SELECT COLUMN_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos'"
            );
            $colunas = array_map(static fn(array $row): string => (string) $row['COLUMN_NAME'], $rows);
        }
        return $colunas;
    }

    /** @return array{dias:int,juros:float,multa:float,total:float,aplicavel:bool,memoria:string} */
    private static function result(int $dias, float $juros, float $multa, string $memoria): array
    {
        return [
            'dias' => $dias,
            'juros' => $juros,
            'multa' => $multa,
            'total' => MathService::roundMoney($juros + $multa),
            'aplicavel' => ($juros + $multa) > 0,
            'memoria' => $memoria,
        ];
    }
}
