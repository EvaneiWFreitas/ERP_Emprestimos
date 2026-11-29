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
}
