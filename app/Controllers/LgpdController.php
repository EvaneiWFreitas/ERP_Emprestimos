<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\DocumentValidator;

final class LgpdController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('lgpd', 'ver');
        $busca = trim((string) $request->input('q', ''));
        $sql = 'SELECT c.*,
                (SELECT COUNT(*) FROM documentos_clientes d WHERE d.cliente_id = c.id) AS documentos,
                (SELECT COUNT(*) FROM consentimentos_lgpd l WHERE l.cliente_id = c.id) AS consentimentos
                FROM clientes c';
        $params = [];
        if ($busca !== '') {
            $sql .= ' WHERE c.nome LIKE ? OR c.cpf_cnpj LIKE ? OR c.codigo LIKE ?';
            $like = '%' . $busca . '%';
            $params = [$like, $like, $like];
        }
        $sql .= ' ORDER BY c.id DESC';
        $rows = Database::fetchAll($sql, $params);
        $this->view('admin/lgpd/index', ['titulo' => 'LGPD', 'rows' => $rows, 'busca' => $busca]);
    }

    public function exportar(Request $request): void
    {
        $this->denyIfMissing('lgpd', 'exportar');
        $id = (int) $request->param('id', 0);
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$id]);
        if (!$cliente) {
            $this->flash('Titular não encontrado.', 'danger');
            $this->redirect('/lgpd');
        }
        Audit::acessoSensivel($id, 'exportar_dados_lgpd', 'Portabilidade dos dados do titular');
        $dados = [
            'gerado_em' => date('c'),
            'finalidade' => 'Portabilidade de dados pessoais (LGPD, art. 18, V)',
            'titular' => [
                'codigo' => $cliente['codigo'],
                'nome' => $cliente['nome'],
                'documento' => DocumentValidator::formatar((string) $cliente['cpf_cnpj']),
                'email' => $cliente['email'],
                'telefone' => $cliente['telefone'],
                'endereco' => implode(', ', array_filter([
                    $cliente['endereco'], $cliente['numero'], $cliente['complemento'],
                    $cliente['bairro'], $cliente['cidade'], $cliente['uf'], $cliente['cep'],
                ])),
                'status' => $cliente['status'],
                'consentimento_lgpd' => (bool) $cliente['consentimento_lgpd'],
                'consentimento_at' => $cliente['consentimento_at'],
                'cadastrado_em' => $cliente['created_at'],
            ],
            'dados_pessoais' => $cliente['tipo'] === 'PF'
                ? Database::fetch('SELECT * FROM clientes_pf WHERE cliente_id = ?', [$id]) ?? []
                : Database::fetch('SELECT * FROM clientes_pj WHERE cliente_id = ?', [$id]) ?? [],
            'solicitacoes' => Database::fetchAll('SELECT * FROM solicitacoes WHERE cliente_id = ? ORDER BY id', [$id]),
            'emprestimos' => Database::fetchAll('SELECT * FROM emprestimos WHERE cliente_id = ? ORDER BY id', [$id]),
            'parcelas' => Database::fetchAll('SELECT p.* FROM parcelas p JOIN emprestimos e ON e.id = p.emprestimo_id WHERE e.cliente_id = ? ORDER BY p.numero', [$id]),
            'pagamentos' => Database::fetchAll('SELECT * FROM pagamentos WHERE cliente_id = ? ORDER BY id', [$id]),
            'contratos' => Database::fetchAll('SELECT numero, status, valor_total, created_at, assinado_em FROM contratos WHERE cliente_id = ? ORDER BY id', [$id]),
            'documentos' => Database::fetchAll('SELECT tipo, nome_original, mime, tamanho, created_at FROM documentos_clientes WHERE cliente_id = ? ORDER BY id', [$id]),
            'consentimentos' => Database::fetchAll('SELECT finalidade, consentido, origem, ip, created_at, revogado_em FROM consentimentos_lgpd WHERE cliente_id = ? ORDER BY id', [$id]),
            'acessos_sensiveis' => Database::fetchAll('SELECT acao, finalidade, ip, created_at FROM acessos_sensiveis WHERE cliente_id = ? ORDER BY id DESC LIMIT 200', [$id]),
        ];
        $json = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="lgpd-cliente-' . (int) $id . '.json"');
        header('Content-Length: ' . (string) strlen((string) $json));
        echo $json;
        exit;
    }

    public function revogar(Request $request): void
    {
        $this->denyIfMissing('lgpd', 'revogar');
        $id = (int) $request->param('id', 0);
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/lgpd');
        }
        $motivo = trim((string) $request->input('motivo', ''));
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$id]);
        if (!$cliente || mb_strlen($motivo) < 5) {
            $this->flash('Titular inválido ou motivo muito curto.', 'danger');
            $this->redirect('/lgpd');
        }
        Database::transaction(function () use ($id, $cliente, $motivo, $request): void {
            if (!$request instanceof Request) {
                throw new \RuntimeException('Requisição inválida.');
            }
            Database::query("UPDATE clientes SET consentimento_lgpd = 0, updated_at = NOW() WHERE id = ?", [$id]);
            Database::query('UPDATE consentimentos_lgpd SET revogado_em = NOW() WHERE cliente_id = ? AND revogado_em IS NULL', [$id]);
            Database::query(
                'INSERT INTO consentimentos_lgpd (cliente_id, titular_nome, titular_documento, finalidade, consentido, origem, ip, created_at) VALUES (?, ?, ?, ?, 0, ?, ?, NOW())',
                [$id, $cliente['nome'], $cliente['cpf_cnpj'], 'Revogação: ' . mb_substr($motivo, 0, 200), 'painel', $request->ip()]
            );
        });
        Audit::acessoSensivel($id, 'revogar_consentimento', $motivo);
        Audit::registrar('editar', 'lgpd', 'clientes', $id, ['acao' => 'revogar_consentimento']);
        $this->flash('Consentimento revogado e registro preservado para fins de comprovação.');
        $this->redirect('/lgpd');
    }
}
