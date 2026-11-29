<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class ParcelaController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('parcelas', 'ver');
        $situacao = (string) $request->input('situacao', '');
        $where = ['1=1'];
        $params = [];
        if (in_array($situacao, ['PENDENTE', 'A_VENCER', 'VENCIDA', 'PARCIAL', 'PAGA', 'RENEGOCIADA', 'CANCELADA'], true)) {
            $where[] = 'pa.situacao = ?';
            $params[] = $situacao;
        }
        $rows = Database::fetchAll(
            'SELECT pa.*, e.numero AS emprestimo_numero, c.nome AS cliente_nome
             FROM parcelas pa JOIN emprestimos e ON e.id = pa.emprestimo_id
             JOIN clientes c ON c.id = e.cliente_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY pa.vencimento, pa.id',
            $params
        );
        $this->view('admin/parcelas/index', ['titulo' => 'Parcelas', 'rows' => $rows, 'situacao' => $situacao]);
    }

    public function editar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('parcelas', 'editar');
        $parcela = Database::fetch('SELECT pa.*, e.numero AS emprestimo_numero, c.nome AS cliente_nome FROM parcelas pa JOIN emprestimos e ON e.id = pa.emprestimo_id JOIN clientes c ON c.id = e.cliente_id WHERE pa.id = ?', [$id]);
        if (!$parcela) {
            $this->flash('Parcela não encontrada.', 'danger');
            $this->redirect('/parcelas');
        }
        $this->view('admin/parcelas/editar', ['titulo' => 'Editar parcela #' . $parcela['numero'], 'parcela' => $parcela]);
    }

    public function salvar(Request $request): void
    {
        $id = (int) $request->input('id', 0);
        $this->denyIfMissing('parcelas', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/parcelas');
        }
        $vencimento = (string) $request->input('vencimento', '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $vencimento)) {
            $this->flash('Vencimento inválido.', 'danger');
            $this->redirect('/parcelas/' . $id . '/editar');
        }
        $parcela = Database::fetch('SELECT * FROM parcelas WHERE id = ?', [$id]);
        if (!$parcela || in_array($parcela['situacao'], ['PAGA', 'CANCELADA'], true)) {
            $this->flash('Parcela não pode ser alterada.', 'danger');
            $this->redirect('/parcelas');
        }
        Database::query('UPDATE parcelas SET vencimento = ?, observacoes = ?, updated_at = NOW() WHERE id = ?', [$vencimento, trim((string) $request->input('observacoes', '')), $id]);
        Audit::registrar('editar', 'parcelas', 'parcelas', $id, ['vencimento' => $vencimento]);
        $this->flash('Parcela atualizada.');
        $this->redirect('/parcelas');
    }

    public function cancelar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('parcelas', 'cancelar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/parcelas');
        }
        $alteradas = Database::query("UPDATE parcelas SET situacao = 'CANCELADA', updated_at = NOW() WHERE id = ? AND situacao NOT IN ('PAGA','CANCELADA')", [$id])->rowCount();
        if ($alteradas > 0) {
            Audit::registrar('cancelar', 'parcelas', 'parcelas', $id);
            $this->flash('Parcela cancelada.');
        } else {
            $this->flash('A parcela não pôde ser cancelada.', 'warning');
        }
        $this->redirect('/parcelas');
    }
}
