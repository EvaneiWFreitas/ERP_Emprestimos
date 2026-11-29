<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\MathService;

final class EmprestimoController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('emprestimos', 'ver');
        $status = (string) $request->input('status', '');
        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['ANALISE', 'APROVADO', 'LIBERADO', 'QUITADO', 'CANCELADO', 'RENEGOCIADO'], true)) {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }
        $rows = Database::fetchAll(
            'SELECT e.*, c.nome AS cliente_nome, c.codigo AS cliente_codigo, p.nome AS produto_nome,
                    (SELECT COUNT(*) FROM parcelas pa WHERE pa.emprestimo_id = e.id) AS total_parcelas,
                    (SELECT COUNT(*) FROM parcelas pa WHERE pa.emprestimo_id = e.id AND pa.situacao = ?) AS pagas
             FROM emprestimos e
             JOIN clientes c ON c.id = e.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = e.produto_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY e.id DESC',
            array_merge(['PAGA'], $params)
        );
        $this->view('admin/emprestimos/list', ['titulo' => 'Empréstimos', 'rows' => $rows, 'status' => $status]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'ver');
        $emprestimo = Database::fetch(
            'SELECT e.*, c.nome AS cliente_nome, c.codigo AS cliente_codigo, c.cpf_cnpj, p.nome AS produto_nome
             FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = e.produto_id WHERE e.id = ?',
            [$id]
        );
        if (!$emprestimo) {
            $this->flash('Empréstimo não encontrado.', 'danger');
            $this->redirect('/emprestimos');
        }
        $parcelas = Database::fetchAll('SELECT * FROM parcelas WHERE emprestimo_id = ? ORDER BY numero', [$id]);
        $pagamentos = Database::fetchAll('SELECT * FROM pagamentos WHERE emprestimo_id = ? AND status = ? ORDER BY data_pagamento DESC', [$id, 'CONFIRMADO']);
        $contratos = Database::fetchAll('SELECT * FROM contratos WHERE emprestimo_id = ? ORDER BY id DESC', [$id]);
        $totalPago = MathService::roundMoney((float) Database::scalar('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE emprestimo_id = ? AND status = ?', [$id, 'CONFIRMADO']));
        $saldo = MathService::roundMoney(max(0, (float) $emprestimo['total_a_pagar'] - $totalPago));
        $this->view('admin/emprestimos/show', [
            'titulo' => 'Empréstimo ' . $emprestimo['numero'],
            'emprestimo' => $emprestimo,
            'parcelas' => $parcelas,
            'pagamentos' => $pagamentos,
            'contratos' => $contratos,
            'totalPago' => $totalPago,
            'saldo' => $saldo,
        ]);
    }

    public function edit(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'editar');
        $emprestimo = $this->find($id);
        if ($emprestimo === null) {
            $this->flash('Empréstimo não encontrado.', 'danger');
            $this->redirect('/emprestimos');
        }
        $this->view('admin/emprestimos/edit', ['titulo' => 'Editar empréstimo ' . $emprestimo['numero'], 'emprestimo' => $emprestimo]);
    }

    public function salvar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/emprestimos/' . $id . '/editar');
        }
        $emprestimo = $this->find($id);
        if ($emprestimo === null) {
            $this->flash('Empréstimo não encontrado.', 'danger');
            $this->redirect('/emprestimos');
        }

        $status = (string) $request->input('status', (string) $emprestimo['status']);
        $statuses = ['ANALISE', 'APROVADO', 'LIBERADO', 'QUITADO', 'CANCELADO', 'RENEGOCIADO'];
        $dataLiberacao = (string) $request->input('data_liberacao', (string) $emprestimo['data_liberacao']);
        $primeiroVencimento = (string) $request->input('primeiro_vencimento', (string) $emprestimo['primeiro_vencimento']);
        if (!in_array($status, $statuses, true) || !$this->dataValida($dataLiberacao) || !$this->dataValida($primeiroVencimento)) {
            $this->flash('Dados inválidos. Confira o status e as datas.', 'danger');
            $this->redirect('/emprestimos/' . $id . '/editar');
        }

        Database::updateTable('emprestimos', $id, [
            'status' => $status,
            'valor_aprovado' => MathService::roundMoney(max(0, (float) $request->input('valor_aprovado', $emprestimo['valor_aprovado']))),
            'taxa_mensal' => MathService::roundMoney(max(0, (float) $request->input('taxa_mensal', $emprestimo['taxa_mensal']))),
            'taxa_anual' => MathService::roundMoney(max(0, (float) $request->input('taxa_anual', $emprestimo['taxa_anual']))),
            'valor_parcela' => MathService::roundMoney(max(0, (float) $request->input('valor_parcela', $emprestimo['valor_parcela']))),
            'valor_juros' => MathService::roundMoney(max(0, (float) $request->input('valor_juros', $emprestimo['valor_juros']))),
            'total_a_pagar' => MathService::roundMoney(max(0, (float) $request->input('total_a_pagar', $emprestimo['total_a_pagar']))),
            'data_liberacao' => $dataLiberacao,
            'primeiro_vencimento' => $primeiroVencimento,
            'garantias' => mb_substr(trim((string) $request->input('garantias', (string) ($emprestimo['garantias'] ?? ''))), 0, 2000),
            'observacoes' => mb_substr(trim((string) $request->input('observacoes', (string) ($emprestimo['observacoes'] ?? ''))), 0, 2000),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::registrar('editar', 'emprestimos', 'emprestimos', $id, ['numero' => $emprestimo['numero']]);
        $this->flash('Empréstimo ' . $emprestimo['numero'] . ' atualizado.');
        $this->redirect('/emprestimos/' . $id);
    }

    public function confirmarExclusao(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'excluir');
        $emprestimo = $this->find($id);
        if ($emprestimo === null) {
            $this->flash('Empréstimo não encontrado.', 'danger');
            $this->redirect('/emprestimos');
        }
        $vinculos = $this->vinculosEmprestimo($id);
        $this->view('admin/emprestimos/confirmar_exclusao', [
            'titulo' => 'Excluir empréstimo ' . $emprestimo['numero'],
            'emprestimo' => $emprestimo,
            'vinculos' => $vinculos,
        ]);
    }

    public function excluir(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'excluir');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/emprestimos');
        }
        $emprestimo = $this->find($id);
        if ($emprestimo === null) {
            $this->flash('Empréstimo não encontrado.', 'danger');
            $this->redirect('/emprestimos');
        }
        $vinculos = $this->vinculosEmprestimo($id);
        if (($vinculos['pagamentos'] ?? 0) > 0 || ($vinculos['contratos'] ?? 0) > 0 || ($vinculos['renegociacoes'] ?? 0) > 0) {
            $this->flash('Empréstimo com pagamentos, contratos ou renegociações não pode ser excluído.', 'danger');
            $this->redirect('/emprestimos/' . $id);
        }
        if ($request->input('confirmar_parcelas', '') !== '1') {
            $this->flash('Confirme a exclusão das parcelas.', 'danger');
            $this->redirect('/emprestimos/' . $id . '/confirmar-exclusao');
        }

        Database::transaction(function () use ($id): void {
            Database::query('DELETE FROM emprestimos WHERE id = ?', [$id]);
        });
        Audit::registrar('excluir', 'emprestimos', 'emprestimos', $id, ['numero' => $emprestimo['numero'], 'parcelas' => $vinculos['parcelas']]);
        $this->flash('Empréstimo ' . $emprestimo['numero'] . ' e suas parcelas foram excluídos.');
        $this->redirect('/emprestimos');
    }

    public function cancelar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'cancelar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/emprestimos/' . $id);
        }
        $emprestimo = Database::fetch('SELECT * FROM emprestimos WHERE id = ?', [$id]);
        if (!$emprestimo || in_array($emprestimo['status'], ['QUITADO', 'CANCELADO'], true)) {
            $this->flash('Empréstimo não pode ser cancelado.', 'danger');
            $this->redirect('/emprestimos');
        }
        if ((int) Database::scalar('SELECT COUNT(*) FROM pagamentos WHERE emprestimo_id = ? AND status = ?', [$id, 'CONFIRMADO']) > 0) {
            $this->flash('Empréstimo com pagamentos confirmados não pode ser cancelado; use estorno.', 'danger');
            $this->redirect('/emprestimos/' . $id);
        }
        Database::transaction(function () use ($id): void {
            Database::query("UPDATE emprestimos SET status = 'CANCELADO', updated_at = NOW() WHERE id = ?", [$id]);
            Database::query("UPDATE parcelas SET situacao = 'CANCELADA', updated_at = NOW() WHERE emprestimo_id = ? AND situacao IN ('PENDENTE','A_VENCER','VENCIDA')", [$id]);
        });
        Audit::registrar('cancelar', 'emprestimos', 'emprestimos', $id);
        $this->flash('Empréstimo cancelado e parcelas baixadas.');
        $this->redirect('/emprestimos/' . $id);
    }

    private function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return Database::fetch(
            'SELECT e.*, c.nome AS cliente_nome, c.codigo AS cliente_codigo, p.nome AS produto_nome
             FROM emprestimos e
             JOIN clientes c ON c.id = e.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = e.produto_id
             WHERE e.id = ?',
            [$id]
        );
    }

    /** @return array<string,int> */
    private function vinculosEmprestimo(int $id): array
    {
        return [
            'parcelas' => (int) Database::scalar('SELECT COUNT(*) FROM parcelas WHERE emprestimo_id = ?', [$id]),
            'pagamentos' => (int) Database::scalar('SELECT COUNT(*) FROM pagamentos WHERE emprestimo_id = ?', [$id]),
            'contratos' => (int) Database::scalar('SELECT COUNT(*) FROM contratos WHERE emprestimo_id = ?', [$id]),
            'renegociacoes' => (int) Database::scalar('SELECT COUNT(*) FROM renegociacoes WHERE emprestimo_id = ?', [$id]),
        ];
    }

    private function dataValida(string $valor): bool
    {
        $partes = explode('-', $valor);
        return count($partes) === 3 && checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
    }
}
