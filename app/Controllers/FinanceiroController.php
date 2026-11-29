<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\FinanceiroService;
use App\Services\MathService;

final class FinanceiroController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'ver');

        $contas = Database::fetchAll('SELECT * FROM contas_bancarias ORDER BY ativo DESC, banco');
        $caixas = Database::fetchAll('SELECT * FROM caixas ORDER BY ativo DESC, nome');
        $movimentacoes = Database::fetchAll(
            'SELECT m.*, cb.banco AS conta_nome, cx.nome AS caixa_nome, cd.banco AS destino_nome
             FROM movimentacoes_financeiras m
             LEFT JOIN contas_bancarias cb ON cb.id = m.conta_bancaria_id
             LEFT JOIN caixas cx ON cx.id = m.caixa_id
             LEFT JOIN contas_bancarias cd ON cd.id = m.conta_destino_id
             ORDER BY m.data DESC, m.id DESC LIMIT 100'
        );
        $contasPagar = Database::fetchAll(
            "SELECT cp.*, m.data AS movimentacao_data
             FROM contas_pagar cp
             LEFT JOIN movimentacoes_financeiras m ON m.id = cp.movimentacao_id
             ORDER BY FIELD(cp.status, 'PENDENTE', 'PAGO', 'CANCELADO'), cp.vencimento ASC"
        );
        $despesas = Database::fetchAll(
            'SELECT d.*, cb.banco AS conta_nome, cx.nome AS caixa_nome
             FROM despesas d
             LEFT JOIN contas_bancarias cb ON cb.id = d.conta_bancaria_id
             LEFT JOIN caixas cx ON cx.id = d.caixa_id
             ORDER BY d.data DESC, d.id DESC LIMIT 100'
        );
        $encargos = Database::fetchAll(
            'SELECT en.*, pa.numero AS parcela_numero, c.nome AS cliente_nome
             FROM encargos en
             JOIN parcelas pa ON pa.id = en.parcela_id
             JOIN emprestimos em ON em.id = pa.emprestimo_id
             JOIN clientes c ON c.id = em.cliente_id
             ORDER BY en.id DESC LIMIT 10'
        );

        $saldoContas = MathService::roundMoney((float) Database::scalar('SELECT COALESCE(SUM(saldo),0) FROM contas_bancarias WHERE ativo = 1'));
        $saldoCaixas = MathService::roundMoney((float) Database::scalar('SELECT COALESCE(SUM(saldo),0) FROM caixas WHERE ativo = 1'));
        $this->view('admin/financeiro/index', [
            'titulo' => 'Financeiro',
            'contas' => $contas,
            'caixas' => $caixas,
            'movimentacoes' => $movimentacoes,
            'contasPagar' => $contasPagar,
            'despesas' => $despesas,
            'encargos' => $encargos,
            'entradasMes' => MathService::roundMoney((float) Database::scalar("SELECT COALESCE(SUM(valor),0) FROM movimentacoes_financeiras WHERE tipo = 'ENTRADA' AND MONTH(data) = MONTH(CURDATE()) AND YEAR(data) = YEAR(CURDATE())")),
            'saidasMes' => MathService::roundMoney((float) Database::scalar("SELECT COALESCE(SUM(valor),0) FROM movimentacoes_financeiras WHERE tipo = 'SAIDA' AND MONTH(data) = MONTH(CURDATE()) AND YEAR(data) = YEAR(CURDATE())")),
            'aPagarPendente' => MathService::roundMoney((float) Database::scalar("SELECT COALESCE(SUM(valor),0) FROM contas_pagar WHERE status = 'PENDENTE'")),
            'aPagarVencido' => MathService::roundMoney((float) Database::scalar("SELECT COALESCE(SUM(valor),0) FROM contas_pagar WHERE status = 'PENDENTE' AND vencimento < CURDATE()")),
            'encargosMes' => MathService::roundMoney((float) Database::scalar('SELECT COALESCE(SUM(valor),0) FROM encargos WHERE MONTH(competencia) = MONTH(CURDATE()) AND YEAR(competencia) = YEAR(CURDATE())')),
            'saldoContas' => $saldoContas,
            'saldoCaixas' => $saldoCaixas,
            'saldoTotal' => MathService::roundMoney($saldoContas + $saldoCaixas),
        ]);
    }

    public function pagarConta(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/financeiro');
        }
        $this->executar('/financeiro', function () use ($request): void {
            FinanceiroService::pagarConta(
                (int) $request->input('id', 0),
                $this->origem($request),
                (string) $request->input('pago_em', date('Y-m-d'))
            );
        }, 'Conta paga, saldo debitado e movimentação registrada.');
    }

    public function transferir(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/financeiro');
        }
        $this->executar('/financeiro', function () use ($request): void {
            FinanceiroService::transferir(
                (int) $request->input('conta_origem_id', 0),
                (int) $request->input('conta_destino_id', 0),
                $request->input('valor', 0),
                (string) $request->input('data', date('Y-m-d')),
                (string) $request->input('descricao', 'Transferência entre contas')
            );
        }, 'Transferência registrada e saldos atualizados.');
    }

    public function criarMovimentacao(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/financeiro');
        }
        $dados = [
            'tipo' => (string) $request->input('tipo', 'ENTRADA'),
            'valor' => $request->input('valor', 0),
            'data' => (string) $request->input('data', date('Y-m-d')),
            'descricao' => (string) $request->input('descricao', ''),
            'categoria' => (string) $request->input('categoria', ''),
            'conta_bancaria_id' => (int) $request->input('conta_bancaria_id', 0) ?: null,
            'caixa_id' => (int) $request->input('caixa_id', 0) ?: null,
            'conta_destino_id' => (int) $request->input('conta_destino_id', 0) ?: null,
        ];
        if ($dados['tipo'] === 'TRANSFERENCIA') {
            $dados['conta_bancaria_id'] = (int) $request->input('conta_origem_id', 0) ?: null;
        }
        $this->executar('/financeiro', static fn() => FinanceiroService::criarMovimentacao($dados), 'Movimentação registrada e saldo atualizado.');
    }

    public function criarDespesa(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/financeiro');
        }
        $dados = [
            'descricao' => (string) $request->input('descricao', ''),
            'valor' => $request->input('valor', 0),
            'data' => (string) $request->input('data', date('Y-m-d')),
            'categoria' => (string) $request->input('categoria', ''),
            'conta_bancaria_id' => (int) $request->input('conta_bancaria_id', 0) ?: null,
            'caixa_id' => (int) $request->input('caixa_id', 0) ?: null,
        ];
        $this->executar('/financeiro', static fn() => FinanceiroService::registrarDespesa($dados), 'Despesa registrada e saldo debitado.');
    }

    public function criarContaPagar(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/financeiro');
        }
        $this->executar('/financeiro', function () use ($request): void {
            $descricao = trim((string) $request->input('descricao', ''));
            $valorRaw = $request->input('valor', '');
            $vencimento = trim((string) $request->input('vencimento', ''));
            if ($descricao === '') {
                throw new \InvalidArgumentException('Informe a descrição da conta.');
            }
            if (!is_numeric($valorRaw) || (float) $valorRaw <= 0) {
                throw new \InvalidArgumentException('Informe um valor maior que zero.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $vencimento)) {
                throw new \InvalidArgumentException('Vencimento inválido.');
            }
            Database::query(
                'INSERT INTO contas_pagar (descricao, fornecedor, valor, vencimento, categoria, status, usuario_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    mb_substr($descricao, 0, 255),
                    mb_substr(trim((string) $request->input('fornecedor', '')), 0, 180) ?: null,
                    MathService::roundMoney((float) $valorRaw),
                    $vencimento,
                    mb_substr(trim((string) $request->input('categoria', '')), 0, 80) ?: null,
                    'PENDENTE',
                    Auth::id(),
                ]
            );
            $id = (int) Database::pdo()->lastInsertId();
            Audit::registrar('criar', 'financeiro', 'contas_pagar', $id, [
                'valor' => MathService::roundMoney((float) $valorRaw),
                'vencimento' => $vencimento,
            ]);
        }, 'Conta a pagar cadastrada como pendente.');
    }

    public function cancelarContaPagar(Request $request): void
    {
        $this->denyIfMissing('financeiro', 'cancelar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/financeiro');
        }
        $this->executar('/financeiro', function () use ($request): void {
            $id = (int) ($request->param('id', 0) ?: $request->input('id', 0));
            Database::transaction(function () use ($id): void {
                $conta = Database::fetch('SELECT id, status FROM contas_pagar WHERE id = ? FOR UPDATE', [$id]);
                if ($conta === null || $conta['status'] !== 'PENDENTE') {
                    throw new \InvalidArgumentException('Somente contas pendentes podem ser canceladas.');
                }
                Database::query("UPDATE contas_pagar SET status = 'CANCELADO' WHERE id = ?", [$id]);
                Audit::registrar('editar', 'financeiro', 'contas_pagar', $id, ['acao' => 'cancelar']);
            });
        }, 'Conta a pagar cancelada.');
    }

    /**
     * Aceita o radio único "origem" (conta:ID ou caixa:ID) e mantém compatibilidade
     * com os campos separados usados anteriormente.
     *
     * @return array{conta_bancaria_id:int|null,caixa_id:int|null}
     */
    private function origem(Request $request): array
    {
        $raw = trim((string) $request->input('origem', ''));
        if ($raw !== '') {
            $partes = explode(':', $raw, 2);
            if (count($partes) === 2 && in_array($partes[0], ['conta', 'caixa'], true)) {
                $id = (int) $partes[1] ?: null;
                return [
                    'conta_bancaria_id' => $partes[0] === 'conta' ? $id : null,
                    'caixa_id' => $partes[0] === 'caixa' ? $id : null,
                ];
            }
        }
        return [
            'conta_bancaria_id' => (int) $request->input('conta_bancaria_id', 0) ?: null,
            'caixa_id' => (int) $request->input('caixa_id', 0) ?: null,
        ];
    }

    private function executar(string $destino, callable $operacao, string $sucesso): void
    {
        try {
            $operacao();
        } catch (\InvalidArgumentException $e) {
            $this->flash($e->getMessage(), 'danger');
            $this->redirect($destino);
        } catch (\Throwable $e) {
            error_log('Erro financeiro: ' . $e->getMessage());
            $this->flash('Não foi possível concluir a operação financeira.', 'danger');
            $this->redirect($destino);
        }
        $this->flash($sucesso);
        $this->redirect($destino);
    }
}
