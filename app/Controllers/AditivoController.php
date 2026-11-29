<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class AditivoController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('contratos', 'editar');
        $contratoId = (int) $request->input('contrato_id', 0);
        $where = ['1=1'];
        $params = [];
        if ($contratoId > 0) {
            $where[] = 'a.contrato_id = ?';
            $params[] = $contratoId;
        }
        $rows = Database::fetchAll(
            'SELECT a.*, co.numero AS contrato_numero, c.nome AS cliente_nome
             FROM aditivos a
             JOIN contratos co ON co.id = a.contrato_id
             JOIN clientes c ON c.id = co.cliente_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC',
            $params
        );
        $this->view('admin/aditivos/index', [
            'titulo' => 'Aditivos contratuais',
            'rows' => $rows,
            'contratoId' => $contratoId,
        ]);
    }

    public function form(Request $request): void
    {
        $this->denyIfMissing('contratos', 'editar');
        $contratoId = (int) $request->input('contrato_id', 0);
        $contratos = Database::fetchAll(
            'SELECT co.*, c.nome AS cliente_nome
             FROM contratos co JOIN clientes c ON c.id = co.cliente_id
             ORDER BY co.id DESC'
        );
        $this->view('admin/aditivos/form', [
            'titulo' => 'Novo aditivo',
            'contratos' => $contratos,
            'contratoId' => $contratoId,
            'temColunaValidade' => $this->temColunaValidade(),
        ]);
    }

    public function salvar(Request $request): void
    {
        $this->denyIfMissing('contratos', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/aditivos');
        }
        $contratoId = (int) $request->input('contrato_id', 0);
        $contrato = Database::fetch('SELECT id, numero FROM contratos WHERE id = ?', [$contratoId]);
        if (!$contrato) {
            $this->flash('Selecione um contrato válido.', 'danger');
            $this->redirect('/aditivos/novo');
        }
        $descricao = trim((string) $request->input('descricao', ''));
        $validade = trim((string) $request->input('validade', ''));
        $conteudo = trim((string) $request->input('conteudo', ''));
        $errors = [];
        if (mb_strlen($descricao) < 5) {
            $errors[] = 'Descreva o aditivo com pelo menos 5 caracteres.';
        }
        if ($validade !== '' && !$this->dataValida($validade)) {
            $errors[] = 'Informe uma data de validade válida.';
        }
        if ($errors !== []) {
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect('/aditivos/novo?contrato_id=' . $contratoId);
        }

        $conteudoValor = $conteudo !== '' ? mb_substr($conteudo, 0, 4000000) : null;
        $colunas = ['contrato_id', 'descricao', 'conteudo', 'created_at'];
        $valores = [$contratoId, mb_substr($descricao, 0, 2000), $conteudoValor, date('Y-m-d H:i:s')];
        if ($this->temColunaValidade()) {
            $colunas[] = 'validade';
            $valores[] = $validade !== '' ? $validade : null;
        } elseif ($validade !== '') {
            $payload = ['validade' => $validade];
            if ($conteudoValor !== null) {
                $decodificado = json_decode($conteudoValor, true);
                $payload = is_array($decodificado)
                    ? array_merge($payload, $decodificado)
                    : array_merge($payload, ['texto' => $conteudoValor]);
            }
            $valores[2] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
        }
        Database::query(
            'INSERT INTO aditivos (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')',
            $valores
        );
        $id = (int) Database::pdo()->lastInsertId();
        Audit::registrar('criar', 'contratos', 'aditivos', $id, [
            'contrato_id' => $contratoId,
            'numero_contrato' => $contrato['numero'],
            'validade' => $validade !== '' ? $validade : null,
        ]);
        $this->flash('Aditivo registrado no contrato ' . $contrato['numero'] . '.');
        $this->redirect('/contratos/' . $contratoId);
    }

    private function temColunaValidade(): bool
    {
        static $existe = null;
        if ($existe === null) {
            $existe = Database::fetch("SHOW COLUMNS FROM aditivos LIKE 'validade'") !== null;
        }
        return $existe;
    }

    private function dataValida(string $data): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $partes)) {
            return false;
        }
        return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
    }
}
