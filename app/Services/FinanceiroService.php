<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use InvalidArgumentException;

final class FinanceiroService
{
    /**
     * Transfere valor entre duas contas bancárias ativas, debitando a origem e creditando o destino.
     */
    public static function transferir(
        int $contaOrigemId,
        int $contaDestinoId,
        mixed $valor,
        string $data,
        string $descricao
    ): int {
        if ($contaOrigemId <= 0 || $contaDestinoId <= 0) {
            throw new InvalidArgumentException('Informe as contas de origem e destino.');
        }
        if ($contaOrigemId === $contaDestinoId) {
            throw new InvalidArgumentException('A conta de destino deve ser diferente da origem.');
        }

        $valor = self::valor($valor);
        $data = self::data($data);
        $descricao = self::descricao($descricao, 'Transferência entre contas');

        return Database::transaction(function () use ($contaOrigemId, $contaDestinoId, $valor, $data, $descricao): int {
            $ids = [$contaOrigemId, $contaDestinoId];
            sort($ids);
            foreach ($ids as $id) {
                self::conta($id);
            }
            $origem = self::conta($contaOrigemId);
            self::garantirSaldo((float) $origem['saldo'], $valor, 'conta bancária de origem');

            Database::query('UPDATE contas_bancarias SET saldo = saldo - ? WHERE id = ?', [$valor, $contaOrigemId]);
            Database::query('UPDATE contas_bancarias SET saldo = saldo + ? WHERE id = ?', [$valor, $contaDestinoId]);

            $movimentacaoId = self::inserirMovimentacao([
                'tipo' => 'TRANSFERENCIA',
                'valor' => $valor,
                'data' => $data,
                'descricao' => $descricao,
                'categoria' => 'Transferências',
                'conta_bancaria_id' => $contaOrigemId,
                'conta_destino_id' => $contaDestinoId,
            ]);

            Audit::registrar('criar', 'financeiro', 'movimentacoes_financeiras', $movimentacaoId, [
                'acao' => 'transferir',
                'conta_origem_id' => $contaOrigemId,
                'conta_destino_id' => $contaDestinoId,
                'valor' => $valor,
            ]);

            return $movimentacaoId;
        });
    }

    /**
     * Registra uma despesa com exatamente uma origem (conta bancária ou caixa) e sua saída correspondente.
     *
     * @return array{despesa_id:int,movimentacao_id:int}
     */
    public static function registrarDespesa(array $dados): array
    {
        $descricao = self::descricao($dados['descricao'] ?? '', '');
        if ($descricao === '') {
            throw new InvalidArgumentException('Informe a descrição da despesa.');
        }
        $valor = self::valor($dados['valor'] ?? 0);
        $data = self::data((string) ($dados['data'] ?? ''));
        $categoria = self::categoria($dados['categoria'] ?? null);
        [$contaId, $caixaId] = self::origem($dados);

        return Database::transaction(function () use ($descricao, $valor, $data, $categoria, $contaId, $caixaId): array {
            $saldo = self::bloquearOrigem($contaId, $caixaId);
            self::garantirSaldo($saldo, $valor, $contaId !== null ? 'conta bancária' : 'caixa');

            Database::query(
                'INSERT INTO despesas (descricao, valor, data, categoria, conta_bancaria_id, caixa_id, usuario_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [$descricao, $valor, $data, $categoria, $contaId, $caixaId, Auth::id()]
            );
            $despesaId = (int) Database::pdo()->lastInsertId();

            $movimentacaoId = self::inserirMovimentacao([
                'tipo' => 'SAIDA',
                'valor' => $valor,
                'data' => $data,
                'descricao' => 'Despesa: ' . $descricao,
                'categoria' => $categoria ?: 'Despesas',
                'conta_bancaria_id' => $contaId,
                'caixa_id' => $caixaId,
            ]);

            self::debitarOrigem($contaId, $caixaId, $valor);
            Audit::registrar('criar', 'financeiro', 'despesas', $despesaId, [
                'movimentacao_id' => $movimentacaoId,
                'valor' => $valor,
                'conta_bancaria_id' => $contaId,
                'caixa_id' => $caixaId,
            ]);

            return ['despesa_id' => $despesaId, 'movimentacao_id' => $movimentacaoId];
        });
    }

    /**
     * Baixa uma conta a pagar pendente com exatamente uma origem, gerando movimentação e auditória.
     *
     * @param array{conta_bancaria_id?:int|null,caixa_id?:int|null} $origem
     * @return array{movimentacao_id:int,valor:float}
     */
    public static function pagarConta(int $contaPagarId, array $origem, string $data): array
    {
        if ($contaPagarId <= 0) {
            throw new InvalidArgumentException('Conta a pagar inválida.');
        }
        $data = self::data($data);
        [$contaId, $caixaId] = self::origem($origem);

        return Database::transaction(function () use ($contaPagarId, $data, $contaId, $caixaId): array {
            $conta = Database::fetch(
                "SELECT * FROM contas_pagar WHERE id = ? AND status = 'PENDENTE' FOR UPDATE",
                [$contaPagarId]
            );
            if ($conta === null) {
                throw new InvalidArgumentException('Conta a pagar não encontrada ou já baixada.');
            }

            $valor = self::valor($conta['valor']);
            $saldo = self::bloquearOrigem($contaId, $caixaId);
            self::garantirSaldo($saldo, $valor, $contaId !== null ? 'conta bancária' : 'caixa');

            $movimentacaoId = self::inserirMovimentacao([
                'tipo' => 'SAIDA',
                'valor' => $valor,
                'data' => $data,
                'descricao' => 'Pagamento: ' . self::descricao($conta['descricao'], 'Conta a pagar'),
                'categoria' => self::categoria($conta['categoria'] ?? null) ?: 'Despesas',
                'conta_bancaria_id' => $contaId,
                'caixa_id' => $caixaId,
            ]);

            Database::query(
                "UPDATE contas_pagar SET status = 'PAGO', pago_em = ?, movimentacao_id = ?, usuario_id = ? WHERE id = ?",
                [$data, $movimentacaoId, Auth::id(), $contaPagarId]
            );
            self::debitarOrigem($contaId, $caixaId, $valor);

            Audit::registrar('editar', 'financeiro', 'contas_pagar', $contaPagarId, [
                'acao' => 'pagar',
                'movimentacao_id' => $movimentacaoId,
                'valor' => $valor,
                'conta_bancaria_id' => $contaId,
                'caixa_id' => $caixaId,
            ]);

            return ['movimentacao_id' => $movimentacaoId, 'valor' => $valor];
        });
    }

    /**
     * Cria uma movimentação avulsa de entrada ou saída. TRANSFERENCIA é delegada ao método específico.
     *
     * @return int ID da movimentação criada
     */
    public static function criarMovimentacao(array $dados): int
    {
        $tipo = strtoupper(trim((string) ($dados['tipo'] ?? '')));
        if ($tipo === 'TRANSFERENCIA') {
            return self::transferir(
                (int) ($dados['conta_bancaria_id'] ?? 0),
                (int) ($dados['conta_destino_id'] ?? 0),
                $dados['valor'] ?? 0,
                (string) ($dados['data'] ?? ''),
                (string) ($dados['descricao'] ?? 'Transferência entre contas')
            );
        }
        if (!in_array($tipo, ['ENTRADA', 'SAIDA'], true)) {
            throw new InvalidArgumentException('Tipo de movimentação inválido.');
        }

        $valor = self::valor($dados['valor'] ?? 0);
        $data = self::data((string) ($dados['data'] ?? ''));
        $descricao = self::descricao($dados['descricao'] ?? '', '');
        if ($descricao === '') {
            throw new InvalidArgumentException('Informe a descrição da movimentação.');
        }
        $categoria = self::categoria($dados['categoria'] ?? null);
        [$contaId, $caixaId] = self::origem($dados);
        $pagamentoId = (int) ($dados['pagamento_id'] ?? 0) ?: null;

        return Database::transaction(function () use ($tipo, $valor, $data, $descricao, $categoria, $contaId, $caixaId, $pagamentoId): int {
            $saldo = self::bloquearOrigem($contaId, $caixaId);
            if ($tipo === 'SAIDA') {
                self::garantirSaldo($saldo, $valor, $contaId !== null ? 'conta bancária' : 'caixa');
                self::debitarOrigem($contaId, $caixaId, $valor);
            } else {
                self::creditarOrigem($contaId, $caixaId, $valor);
            }

            $movimentacaoId = self::inserirMovimentacao([
                'tipo' => $tipo,
                'valor' => $valor,
                'data' => $data,
                'descricao' => $descricao,
                'categoria' => $categoria ?: ($tipo === 'ENTRADA' ? 'Recebimentos' : 'Despesas'),
                'conta_bancaria_id' => $contaId,
                'caixa_id' => $caixaId,
                'pagamento_id' => $pagamentoId,
            ]);

            Audit::registrar('criar', 'financeiro', 'movimentacoes_financeiras', $movimentacaoId, [
                'tipo' => $tipo,
                'valor' => $valor,
                'conta_bancaria_id' => $contaId,
                'caixa_id' => $caixaId,
            ]);

            return $movimentacaoId;
        });
    }

    /** @return array{0:int|null,1:int|null} */
    private static function origem(array $dados): array
    {
        $contaId = (int) ($dados['conta_bancaria_id'] ?? 0) ?: null;
        $caixaId = (int) ($dados['caixa_id'] ?? 0) ?: null;
        if (($contaId === null) === ($caixaId === null)) {
            throw new InvalidArgumentException('Selecione exatamente uma origem: conta bancária ou caixa.');
        }
        return [$contaId, $caixaId];
    }

    /** @return array<string,mixed> */
    private static function conta(int $id): array
    {
        $row = Database::fetch('SELECT * FROM contas_bancarias WHERE id = ? AND ativo = 1 FOR UPDATE', [$id]);
        if ($row === null) {
            throw new InvalidArgumentException('Conta bancária inválida ou inativa.');
        }
        return $row;
    }

    /** @return array<string,mixed> */
    private static function caixa(int $id): array
    {
        $row = Database::fetch('SELECT * FROM caixas WHERE id = ? AND ativo = 1 FOR UPDATE', [$id]);
        if ($row === null) {
            throw new InvalidArgumentException('Caixa inválido ou inativo.');
        }
        return $row;
    }

    private static function bloquearOrigem(?int $contaId, ?int $caixaId): float
    {
        if ($contaId !== null) {
            return (float) self::conta($contaId)['saldo'];
        }
        if ($caixaId !== null) {
            return (float) self::caixa($caixaId)['saldo'];
        }
        throw new InvalidArgumentException('Selecione exatamente uma origem: conta bancária ou caixa.');
    }

    private static function debitarOrigem(?int $contaId, ?int $caixaId, float $valor): void
    {
        if ($contaId !== null) {
            Database::query('UPDATE contas_bancarias SET saldo = saldo - ? WHERE id = ?', [$valor, $contaId]);
            return;
        }
        Database::query('UPDATE caixas SET saldo = saldo - ? WHERE id = ?', [$valor, $caixaId]);
    }

    private static function creditarOrigem(?int $contaId, ?int $caixaId, float $valor): void
    {
        if ($contaId !== null) {
            Database::query('UPDATE contas_bancarias SET saldo = saldo + ? WHERE id = ?', [$valor, $contaId]);
            return;
        }
        Database::query('UPDATE caixas SET saldo = saldo + ? WHERE id = ?', [$valor, $caixaId]);
    }

    private static function garantirSaldo(float $saldo, float $valor, string $origem): void
    {
        if ($saldo + 0.005 < $valor) {
            throw new InvalidArgumentException('Saldo insuficiente na ' . $origem . '.');
        }
    }

    private static function inserirMovimentacao(array $dados): int
    {
        Database::query(
            'INSERT INTO movimentacoes_financeiras
                (tipo, valor, data, descricao, categoria, conta_bancaria_id, caixa_id, conta_destino_id, pagamento_id, usuario_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $dados['tipo'],
                $dados['valor'],
                $dados['data'],
                mb_substr((string) $dados['descricao'], 0, 255),
                isset($dados['categoria']) && $dados['categoria'] !== '' ? mb_substr((string) $dados['categoria'], 0, 80) : null,
                $dados['conta_bancaria_id'] ?? null,
                $dados['caixa_id'] ?? null,
                $dados['conta_destino_id'] ?? null,
                $dados['pagamento_id'] ?? null,
                Auth::id(),
            ]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    private static function valor(mixed $raw): float
    {
        if (is_string($raw) && trim($raw) !== '' && !is_numeric($raw)) {
            throw new InvalidArgumentException('Informe um valor numérico válido.');
        }
        $valor = MathService::roundMoney((float) $raw);
        if ($valor <= 0) {
            throw new InvalidArgumentException('Informe um valor maior que zero.');
        }
        return $valor;
    }

    private static function data(string $raw): string
    {
        $raw = trim($raw);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $partes)
            || !checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new InvalidArgumentException('Data inválida.');
        }
        return $raw;
    }

    private static function descricao(mixed $raw, string $padrao): string
    {
        $texto = trim((string) $raw);
        return $texto === '' ? $padrao : mb_substr($texto, 0, 255);
    }

    private static function categoria(mixed $raw): ?string
    {
        $texto = trim((string) $raw);
        return $texto === '' ? null : mb_substr($texto, 0, 80);
    }
}
