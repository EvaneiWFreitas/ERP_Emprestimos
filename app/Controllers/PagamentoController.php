<?php


declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\LateFeeService;
use App\Services\MathService;

final class PagamentoController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('pagamentos', 'ver');
        $status = (string) $request->input('status', '');
        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['CONFIRMADO', 'ESTORNADO'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        $rows = Database::fetchAll(
            'SELECT p.*, c.nome AS cliente_nome, e.numero AS emprestimo_numero
             FROM pagamentos p JOIN clientes c ON c.id = p.cliente_id
             JOIN emprestimos e ON e.id = p.emprestimo_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY p.id DESC',
            $params
        );
        $this->view('admin/pagamentos/list', ['titulo' => 'Pagamentos', 'rows' => $rows, 'status' => $status]);
    }

    public function form(Request $request): void
    {
        $this->denyIfMissing('pagamentos', 'criar');
        $emprestimoId = (int) $request->input('emprestimo_id', 0);
        $emprestimos = Database::fetchAll('SELECT e.id, e.numero, c.nome AS cliente_nome, e.status FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id WHERE e.status IN (?, ?, ?) ORDER BY e.id DESC', ['APROVADO', 'LIBERADO', 'RENEGOCIADO']);
        $parcelas = [];
        if ($emprestimoId > 0) {
            $parcelas = Database::fetchAll("SELECT * FROM parcelas WHERE emprestimo_id = ? AND situacao <> 'PAGA' ORDER BY numero", [$emprestimoId]);
        }
        $contas = Database::fetchAll('SELECT id, banco, agencia, conta FROM contas_bancarias WHERE ativo = 1 ORDER BY banco');
        $caixas = Database::fetchAll('SELECT id, nome FROM caixas WHERE ativo = 1 ORDER BY nome');
        $this->view('admin/pagamentos/form', [
            'titulo' => 'Registrar pagamento',
            'emprestimos' => $emprestimos,
            'parcelas' => $parcelas,
            'contas' => $contas,
            'caixas' => $caixas,
            'emprestimoId' => $emprestimoId,
            'previa' => null,
        ]);
    }

    public function salvar(Request $request): void
    {
        $this->denyIfMissing('pagamentos', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/pagamentos/novo');
        }
        $emprestimoId = (int) $request->input('emprestimo_id', 0);
        $emprestimo = Database::fetch('SELECT * FROM emprestimos WHERE id = ?', [$emprestimoId]);
        if (!$emprestimo) {
            $this->flash('Empréstimo inválido.', 'danger');
            $this->redirect('/pagamentos/novo');
        }
        $parcelaId = (int) $request->input('parcela_id', 0);
        if ($parcelaId > 0 && (int) Database::scalar('SELECT COUNT(*) FROM parcelas WHERE id = ? AND emprestimo_id = ?', [$parcelaId, $emprestimoId]) === 0) {
            $this->flash('A parcela selecionada não pertence a este empréstimo.', 'danger');
            $this->redirect('/pagamentos/novo?emprestimo_id=' . $emprestimoId);
        }
        $dataPagamento = (string) $request->input('data_pagamento', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPagamento)) {
            $this->flash('Data de pagamento inválida.', 'danger');
            $this->redirect('/pagamentos/novo?emprestimo_id=' . $emprestimoId);
        }
        $valorInfo = $this->calcularValor(
            $parcelaId,
            $dataPagamento,
            (float) $request->input('valor', 0),
            (float) $request->input('desconto', 0),
            trim((string) $request->input('justificativa_desconto', ''))
        );
        if (isset($valorInfo['erro'])) {
            $this->flash($valorInfo['erro'], 'danger');
            $this->redirect('/pagamentos/novo?emprestimo_id=' . $emprestimoId);
        }
        $valor = MathService::roundMoney(max(0, $valorInfo['valor']));
        if ($valor <= 0) {
            $this->flash('Informe um valor positivo.', 'danger');
            $this->redirect('/pagamentos/novo?emprestimo_id=' . $emprestimoId);
        }

        $contaId = (int) $request->input('conta_bancaria_id', 0) ?: null;
        $caixaId = (int) $request->input('caixa_id', 0) ?: null;
        if (($contaId === null) === ($caixaId === null)) {
            $this->flash('Selecione exatamente uma conta bancária ou um caixa de entrada.', 'danger');
            $this->redirect('/pagamentos/novo');
        }
        if ($contaId !== null && (int) Database::scalar('SELECT COUNT(*) FROM contas_bancarias WHERE id = ? AND ativo = 1', [$contaId]) === 0) {
            $this->flash('Conta bancária inválida ou inativa.', 'danger');
            $this->redirect('/pagamentos/novo');
        }
        if ($caixaId !== null && (int) Database::scalar('SELECT COUNT(*) FROM caixas WHERE id = ? AND ativo = 1', [$caixaId]) === 0) {
            $this->flash('Caixa inválido ou inativo.', 'danger');
            $this->redirect('/pagamentos/novo');
        }
        $meio = in_array((string) $request->input('meio_pagamento', 'PIX'), ['PIX', 'TED', 'TRANSFERENCIA', 'DINHEIRO', 'CARTAO', 'BOLETO'], true) ? (string) $request->input('meio_pagamento') : 'PIX';
        $tipo = in_array((string) $request->input('tipo', 'PARCELA'), ['PARCELA', 'ANTECIPADO', 'QUITACAO'], true) ? (string) $request->input('tipo') : 'PARCELA';
        $numero = 'PG-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));

        $justificativaDesconto = trim((string) $request->input('justificativa_desconto', ''));
        $pagamentoId = Database::transaction(function () use ($emprestimo, $parcelaId, $valor, $valorInfo, $dataPagamento, $meio, $tipo, $numero, $contaId, $caixaId, $request, $justificativaDesconto): int {
            Database::query(
                'INSERT INTO pagamentos (numero, parcela_id, emprestimo_id, cliente_id, valor, juros_mora, multa, desconto, meio_pagamento, referencia, data_pagamento, tipo, caixa_id, usuario_id, observacoes, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $numero, $parcelaId ?: null, $emprestimo['id'], $emprestimo['cliente_id'], $valor,
                    $valorInfo['juros'], $valorInfo['multa'], $valorInfo['desconto'], $meio,
                    trim((string) $request->input('referencia', '')), $dataPagamento, $tipo, $caixaId, Auth::id(),
                    trim((string) $request->input('observacoes', '') . ' | ' . ($valorInfo['memoria'] ?? '')
                        . ($justificativaDesconto !== '' ? ' | Justificativa do desconto: ' . $justificativaDesconto : '')),
                ]
            );
            $pagamentoId = (int) Database::pdo()->lastInsertId();

            if ($parcelaId > 0) {
                $parcela = Database::fetch('SELECT * FROM parcelas WHERE id = ?', [$parcelaId]);
                $baseEncargos = MathService::roundMoney(max(0, (float) $parcela['valor_parcela'] - (float) $parcela['valor_pago']));
                $novoPago = MathService::roundMoney((float) $parcela['valor_pago'] + $valor - $valorInfo['juros'] - $valorInfo['multa'] + $valorInfo['desconto']);

                $devido = MathService::roundMoney((float) $parcela['valor_parcela'] - (float) $parcela['desconto']);
                $situacao = $novoPago + 0.01 >= $devido ? 'PAGA' : 'PARCIAL';
                Database::query(
                    'UPDATE parcelas SET valor_pago = ?, juros_mora = ?, multa = ?, situacao = ?, pago_em = ?, updated_at = NOW() WHERE id = ? AND emprestimo_id = ?',
                    [$novoPago, $valorInfo['juros'] > 0 ? $valorInfo['juros'] : $parcela['juros_mora'], $valorInfo['multa'] > 0 ? $valorInfo['multa'] : $parcela['multa'], $situacao, $situacao === 'PAGA' ? $dataPagamento : null, $parcelaId, $emprestimo['id']]
                );
                if ($valorInfo['juros'] > 0 || $valorInfo['multa'] > 0) {
                    LateFeeService::registrarEncargos($valorInfo, [
                        'parcela_id' => $parcelaId,
                        'pagamento_id' => $pagamentoId,
                        'base_calculo' => $baseEncargos,
                        'dias_atraso' => (int) ($valorInfo['dias'] ?? 0),
                        'competencia' => $dataPagamento,
                    ]);
                }
            }


            Database::query(
                'INSERT INTO movimentacoes_financeiras (tipo, valor, data, descricao, categoria, conta_bancaria_id, caixa_id, pagamento_id, usuario_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                ['ENTRADA', $valor, $dataPagamento, 'Recebimento ' . $numero, 'Recebimentos', $contaId, $caixaId, $pagamentoId, Auth::id()]
            );
            if ($contaId !== null) {
                Database::query('UPDATE contas_bancarias SET saldo = saldo + ? WHERE id = ?', [$valor, $contaId]);
            }
            if ($caixaId !== null) {
                Database::query('UPDATE caixas SET saldo = saldo + ? WHERE id = ?', [$valor, $caixaId]);
            }
            $this->atualizarStatusEmprestimo((int) $emprestimo['id']);
            return $pagamentoId;
        });

        Audit::registrar('criar', 'pagamentos', 'pagamentos', $pagamentoId, ['numero' => $numero]);
        if ($valorInfo['desconto'] > 0) {
            Audit::registrar('desconto', 'pagamentos', 'pagamentos', $pagamentoId, [
                'valor' => $valorInfo['desconto'],
                'justificativa' => $justificativaDesconto,
            ]);
        }
        $this->flash('Pagamento ' . $numero . ' registrado e conciliado.');
        $this->redirect('/pagamentos/' . $pagamentoId);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('pagamentos', 'ver');
        $pagamento = Database::fetch(
            'SELECT p.*, c.nome AS cliente_nome, e.numero AS emprestimo_numero
             FROM pagamentos p JOIN clientes c ON c.id = p.cliente_id
             JOIN emprestimos e ON e.id = p.emprestimo_id WHERE p.id = ?',
            [$id]
        );
        if (!$pagamento) {
            $this->flash('Pagamento não encontrado.', 'danger');
            $this->redirect('/pagamentos');
        }
        $movimentacao = Database::fetch('SELECT * FROM movimentacoes_financeiras WHERE pagamento_id = ? ORDER BY id DESC LIMIT 1', [$id]);
        $estornos = Database::fetchAll('SELECT * FROM estornos WHERE pagamento_id = ? ORDER BY id DESC', [$id]);
        $this->view('admin/pagamentos/show', ['titulo' => 'Pagamento ' . $pagamento['numero'], 'pagamento' => $pagamento, 'movimentacao' => $movimentacao ?? [], 'estornos' => $estornos]);
    }

    public function estornar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('pagamentos', 'cancelar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/pagamentos/' . $id);
        }
        $pagamento = Database::fetch('SELECT * FROM pagamentos WHERE id = ?', [$id]);
        $motivo = trim((string) $request->input('motivo', ''));
        if (!$pagamento || $pagamento['status'] !== 'CONFIRMADO' || mb_strlen($motivo) < 5) {
            $this->flash('Pagamento não pode ser estornado ou motivo muito curto.', 'danger');
            $this->redirect('/pagamentos/' . $id);
        }
        if ((int) Database::scalar('SELECT COUNT(*) FROM estornos WHERE pagamento_id = ?', [$id]) > 0) {
            $this->flash('Este pagamento já foi estornado.', 'warning');
            $this->redirect('/pagamentos/' . $id);
        }
        Database::transaction(function () use ($pagamento, $id, $motivo): void {
            Database::query('INSERT INTO estornos (pagamento_id, valor, motivo, usuario_id, created_at) VALUES (?, ?, ?, ?, NOW())', [$id, $pagamento['valor'], $motivo, Auth::id()]);
            Database::query("UPDATE pagamentos SET status = 'ESTORNADO' WHERE id = ?", [$id]);
            if ($pagamento['parcela_id']) {
                $parcela = Database::fetch('SELECT * FROM parcelas WHERE id = ?', [$pagamento['parcela_id']]);
                $novoPago = MathService::roundMoney(max(0, (float) $parcela['valor_pago'] - $pagamento['valor'] + (float) $pagamento['juros_mora'] + (float) $pagamento['multa'] - (float) $pagamento['desconto']));
                $situacao = $novoPago <= 0
                    ? ((string) $parcela['vencimento'] < date('Y-m-d') ? 'VENCIDA' : 'A_VENCER')
                    : 'PARCIAL';
                Database::query(
                    'UPDATE parcelas SET valor_pago = ?, juros_mora = ?, multa = ?, situacao = ?, pago_em = NULL, updated_at = NOW() WHERE id = ?',
                    [
                        $novoPago,
                        MathService::roundMoney(max(0, (float) $parcela['juros_mora'] - (float) $pagamento['juros_mora'])),
                        MathService::roundMoney(max(0, (float) $parcela['multa'] - (float) $pagamento['multa'])),
                        $situacao,
                        $pagamento['parcela_id'],
                    ]
                );
                Database::query('UPDATE encargos SET estornado = 1, memorando_calculo = CONCAT_WS(\' | \', COALESCE(memorando_calculo, \'\'), ?) WHERE pagamento_id = ?', ['Estornado pelo estorno do pagamento ' . $pagamento['numero'], $id]);
            }
            $mov = Database::fetch('SELECT * FROM movimentacoes_financeiras WHERE pagamento_id = ? ORDER BY id DESC LIMIT 1', [$id]);
            if ($mov) {
                Database::query('INSERT INTO movimentacoes_financeiras (tipo, valor, data, descricao, categoria, conta_bancaria_id, caixa_id, usuario_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())', ['SAIDA', $mov['valor'], date('Y-m-d'), 'Estorno ' . $pagamento['numero'], 'Estornos', $mov['conta_bancaria_id'], $mov['caixa_id'], Auth::id()]);
                if ($mov['conta_bancaria_id']) Database::query('UPDATE contas_bancarias SET saldo = saldo - ? WHERE id = ?', [$mov['valor'], $mov['conta_bancaria_id']]);
                if ($mov['caixa_id']) Database::query('UPDATE caixas SET saldo = saldo - ? WHERE id = ?', [$mov['valor'], $mov['caixa_id']]);
            }
            $this->atualizarStatusEmprestimo((int) $pagamento['emprestimo_id']);
        });
        Audit::registrar('estornar', 'pagamentos', 'pagamentos', $id, ['motivo' => $motivo]);
        $this->flash('Pagamento estornado e movimentações revertidas.');
        $this->redirect('/pagamentos/' . $id);
    }

    private function renderForm(Request $request, ?array $previa = null): void
    {
        $emprestimoId = (int) $request->input('emprestimo_id', 0);
        $emprestimos = Database::fetchAll('SELECT e.id, e.numero, c.nome AS cliente_nome, e.status FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id WHERE e.status IN (?, ?, ?) ORDER BY e.id DESC', ['APROVADO', 'LIBERADO', 'RENEGOCIADO']);
        $parcelas = $emprestimoId > 0 ? Database::fetchAll("SELECT * FROM parcelas WHERE emprestimo_id = ? AND situacao <> 'PAGA' ORDER BY numero", [$emprestimoId]) : [];
        $contas = Database::fetchAll('SELECT id, banco, agencia, conta FROM contas_bancarias WHERE ativo = 1 ORDER BY banco');
        $caixas = Database::fetchAll('SELECT id, nome FROM caixas WHERE ativo = 1 ORDER BY nome');
        $this->view('admin/pagamentos/form', [
            'titulo' => 'Registrar pagamento',
            'emprestimos' => $emprestimos,
            'parcelas' => $parcelas,
            'contas' => $contas,
            'caixas' => $caixas,
            'emprestimoId' => $emprestimoId,
            'previa' => $previa,
        ]);
    }

    private function calcularValor(int $parcelaId, string $data, float $informado, float $desconto, string $justificativa): array
    {
        if ($parcelaId < 1) {
            if ($desconto > 0) {
                return ['erro' => 'Desconto exige uma parcela vinculada e justificativa.'];
            }
            return ['valor' => $informado, 'juros' => 0.0, 'multa' => 0.0, 'desconto' => 0.0, 'dias' => 0, 'memoria' => 'Pagamento sem parcela vinculada.'];
        }
        $parcela = Database::fetch(
            'SELECT pa.valor_parcela, pa.valor_pago, pa.vencimento,
                    pr.taxa_mensal, pr.taxa_anual, pr.juros_mora_mensal, pr.multa_percentual,
                    pr.limite_legal_validado, pr.observacoes_juridicas, pr.prazo_max
             FROM parcelas pa JOIN emprestimos e ON e.id = pa.emprestimo_id
             LEFT JOIN produtos_emprestimo pr ON pr.id = e.produto_id WHERE pa.id = ?',
            [$parcelaId]
        );

        if (!$parcela) {
            return ['erro' => 'Parcela não encontrada.'];
        }
        $encargos = LateFeeService::calculate(
            MathService::roundMoney(max(0, (float) $parcela['valor_parcela'] - (float) $parcela['valor_pago'])),
            (string) $parcela['vencimento'],
            $data,
            $parcela
        );
        $juros = MathService::roundMoney(max(0, (float) $encargos['juros']));
        $multa = MathService::roundMoney(max(0, (float) $encargos['multa']));
        $desconto = MathService::roundMoney(max(0, $desconto));
        if ($desconto > 0) {
            if (mb_strlen($justificativa) < 5) {
                return ['erro' => 'Informe a justificativa do desconto (mínimo 5 caracteres).'];
            }
            $limitePercentual = max(0.0, (float) config('limite_desconto_percentual', '10'));
            $limite = MathService::roundMoney((float) $parcela['valor_parcela'] * $limitePercentual / 100);
            if ($desconto > $limite) {
                return ['erro' => 'Desconto acima do limite parametrizado de ' . number_format($limitePercentual, 2, ',', '.') . '% da parcela.'];
            }
        }
        $aberto = MathService::roundMoney((float) $parcela['valor_parcela'] + $juros + $multa - (float) $parcela['valor_pago'] - $desconto);
        if ($informado > $aberto + 0.01) {
            return ['erro' => 'Valor informado excede o saldo em aberto da parcela (' . money($aberto) . ').'];
        }
        return [
            'valor' => $informado > 0 ? $informado : $aberto,
            'juros' => $juros,
            'multa' => $multa,
            'desconto' => $desconto,
            'dias' => (int) $encargos['dias'],
            'memoria' => $encargos['memoria'],
        ];

    }

    private function atualizarStatusEmprestimo(int $emprestimoId): void
    {
        $total = (int) Database::scalar('SELECT COUNT(*) FROM parcelas WHERE emprestimo_id = ?', [$emprestimoId]);
        $pagas = (int) Database::scalar("SELECT COUNT(*) FROM parcelas WHERE emprestimo_id = ? AND situacao = 'PAGA'", [$emprestimoId]);
        if ($total > 0 && $pagas === $total) {
            Database::query("UPDATE emprestimos SET status = 'QUITADO', updated_at = NOW() WHERE id = ?", [$emprestimoId]);
        } elseif ($total > 0) {
            Database::query(
                "UPDATE emprestimos SET status = CASE WHEN status = 'APROVADO' THEN 'LIBERADO' ELSE status END,
                 updated_at = NOW() WHERE id = ? AND status NOT IN ('CANCELADO', 'QUITADO')",
                [$emprestimoId]
            );
        }
    }
}

