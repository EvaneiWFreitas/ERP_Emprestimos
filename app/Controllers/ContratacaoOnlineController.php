<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\DocumentValidator;
use App\Services\MathService;

final class ContratacaoOnlineController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'ver');
        $status = (string) $request->input('status', '');
        $busca = trim((string) $request->input('q', ''));
        $where = ["s.origem = 'SITE'"];
        $params = [];
        if (in_array($status, ['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'APROVADA', 'REPROVADA'], true)) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        if ($busca !== '') {
            $where[] = '(s.nome LIKE ? OR s.protocolo LIKE ? OR s.email LIKE ? OR s.cpf_cnpj LIKE ?)';
            $like = '%' . $busca . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $rows = Database::fetchAll(
            'SELECT s.*, p.nome AS produto_nome FROM solicitacoes s
             LEFT JOIN produtos_emprestimo p ON p.id = s.produto_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id DESC',
            $params
        );
        $this->view('admin/contratacoes/index', [
            'titulo' => 'Contratações online',
            'rows' => $rows,
            'status' => $status,
            'busca' => $busca,
        ]);
    }

    public function show(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'ver');
        $row = $this->find((int) $request->param('id', 0));
        if ($row === null) {
            $this->flash('Contratação online não encontrada.', 'danger');
            $this->redirect('/contratacoes-online');
        }
        $this->view('admin/contratacoes/show', [
            'titulo' => 'Contratação online ' . $row['protocolo'],
            'row' => $row,
        ]);
    }

    public function edit(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'editar');
        $row = $this->find((int) $request->param('id', 0));
        if ($row === null) {
            $this->flash('Contratação online não encontrada.', 'danger');
            $this->redirect('/contratacoes-online');
        }
        $produtos = Database::fetchAll('SELECT id, nome, tipo_cliente FROM produtos_emprestimo WHERE ativo = 1 ORDER BY nome');
        $this->view('admin/contratacoes/edit', [
            'titulo' => 'Editar contratação online ' . $row['protocolo'],
            'row' => $row,
            'produtos' => $produtos,
        ]);
    }

    public function update(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/contratacoes-online');
        }
        $id = (int) $request->param('id', 0);
        $row = $this->find($id);
        if ($row === null) {
            $this->flash('Contratação online não encontrada.', 'danger');
            $this->redirect('/contratacoes-online');
        }

        $produtoId = (int) $request->input('produto_id', 0);
        $produto = $produtoId > 0
            ? Database::fetch('SELECT id, tipo_cliente FROM produtos_emprestimo WHERE id = ? AND ativo = 1', [$produtoId])
            : null;
        $tipoCliente = strtoupper(trim((string) $request->input('tipo_cliente', 'PF')));
        if (!in_array($tipoCliente, ['PF', 'PJ'], true)) {
            $tipoCliente = 'PF';
        }
        $nome = trim((string) $request->input('nome', ''));
        $documento = DocumentValidator::onlyDigits((string) $request->input('cpf_cnpj', ''));
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $telefone = trim((string) $request->input('telefone', ''));
        $valor = MathService::roundMoney((float) $request->input('valor_solicitado', 0));
        $renda = MathService::roundMoney((float) $request->input('renda_faturamento', 0));
        $finalidade = mb_substr(trim((string) $request->input('finalidade', '')), 0, 255);
        $observacoes = mb_substr(trim((string) $request->input('observacoes', '')), 0, 2000);
        $status = (string) $request->input('status', 'NOVA');

        $errors = [];
        if ($produtoId > 0 && !$produto) $errors[] = 'Produto inválido ou inativo.';
        if ($produto && !in_array((string) $produto['tipo_cliente'], [$tipoCliente, 'AMBOS'], true)) $errors[] = 'Produto não disponível para este tipo de cliente.';
        if (mb_strlen($nome) < 3) $errors[] = 'Informe o nome completo.';
        if (!DocumentValidator::validarDocumento($tipoCliente, $documento)) $errors[] = 'Documento inválido.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Informe um e-mail válido.';
        if ($telefone !== '' && mb_strlen($telefone) < 8) $errors[] = 'Informe um telefone válido.';
        if ($valor <= 0) $errors[] = 'Informe o valor solicitado.';
        if ($renda < 0) $errors[] = 'A renda não pode ser negativa.';
        if (mb_strlen($finalidade) < 5) $errors[] = 'Descreva a finalidade do crédito.';
        if (!in_array($status, ['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'APROVADA', 'REPROVADA'], true)) $errors[] = 'Status inválido.';
        if ($errors !== []) {
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect('/contratacoes-online/' . $id . '/editar');
        }

        Database::updateTable('solicitacoes', $id, [
            'produto_id' => $produtoId > 0 ? $produtoId : null,
            'tipo_cliente' => $tipoCliente,
            'nome' => $nome,
            'cpf_cnpj' => DocumentValidator::formatar($documento),
            'email' => $email,
            'telefone' => $telefone,
            'valor_solicitado' => $valor,
            'finalidade' => $finalidade,
            'renda_faturamento' => $renda,
            'status' => $status,
            'observacoes' => $observacoes,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::registrar('editar', 'solicitacoes', 'solicitacoes', $id, ['protocolo' => $row['protocolo'], 'origem' => 'SITE']);
        $this->flash('Contratação online ' . $row['protocolo'] . ' atualizada.');
        $this->redirect('/contratacoes-online/' . $id);
    }

    public function destroy(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'excluir');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/contratacoes-online');
        }
        $id = (int) $request->param('id', 0);
        $row = $this->find($id);
        if ($row === null) {
            $this->flash('Contratação online não encontrada.', 'danger');
            $this->redirect('/contratacoes-online');
        }
        Database::query('DELETE FROM solicitacoes WHERE id = ? AND origem = ?', [$id, 'SITE']);
        Audit::registrar('excluir', 'solicitacoes', 'solicitacoes', $id, ['protocolo' => $row['protocolo'], 'origem' => 'SITE']);
        $this->flash('Contratação online ' . $row['protocolo'] . ' excluída.');
        $this->redirect('/contratacoes-online');
    }

    private function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = Database::fetch(
            'SELECT s.*, p.nome AS produto_nome FROM solicitacoes s
             LEFT JOIN produtos_emprestimo p ON p.id = s.produto_id
             WHERE s.id = ? AND s.origem = ?',
            [$id, 'SITE']
        );
        return $row ?: null;
    }
}
