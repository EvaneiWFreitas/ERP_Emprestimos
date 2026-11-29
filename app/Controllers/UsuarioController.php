<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class UsuarioController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('usuarios', 'ver');
        $rows = Database::fetchAll(
            'SELECT u.id, u.nome, u.email, u.ativo, u.ultimo_acesso, p.nome AS perfil
             FROM usuarios u JOIN perfis p ON p.id = u.perfil_id ORDER BY u.id DESC'
        );
        $this->view('admin/usuarios/list', ['titulo' => 'Usuários e permissões', 'rows' => $rows]);
    }

    public function form(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('usuarios', $id > 0 ? 'editar' : 'criar');
        $row = $id > 0 ? Database::fetch('SELECT * FROM usuarios WHERE id = ?', [$id]) : null;
        $profiles = Database::fetchAll('SELECT * FROM perfis ORDER BY nivel DESC, nome');
        $permissions = Database::fetchAll('SELECT * FROM permissoes ORDER BY modulo, acao');
        $selected = $id > 0
            ? array_column(Database::fetchAll('SELECT permissao_id FROM usuario_permissao WHERE usuario_id = ?', [$id]), 'permissao_id')
            : [];

        $this->view('admin/usuarios/form', [
            'titulo' => $id > 0 ? 'Editar usuário' : 'Novo usuário',
            'row' => $row ?? [],
            'profiles' => $profiles,
            'permissions' => $permissions,
            'selected' => array_map('intval', $selected),
        ]);
    }

    public function salvar(Request $request): void
    {
        $id = (int) $request->input('id', 0);
        $this->denyIfMissing('usuarios', $id > 0 ? 'editar' : 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/usuarios');
        }

        $nome = trim((string) $request->input('nome', ''));
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $senha = (string) $request->input('senha', '');
        $perfil = (int) $request->input('perfil_id', 0);
        $permissoes = $request->input('permissoes', []);
        if (!is_array($permissoes)) {
            $permissoes = [];
        }

        $errors = [];
        if (mb_strlen($nome) < 3) $errors[] = 'Nome muito curto.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail inválido.';
        if ($id === 0 && mb_strlen($senha) < 8) $errors[] = 'Senha deve ter ao menos 8 caracteres.';
        if ($senha !== '' && mb_strlen($senha) < 8) $errors[] = 'Senha deve ter ao menos 8 caracteres.';
        if (!Database::fetch('SELECT id FROM perfis WHERE id = ?', [$perfil])) $errors[] = 'Perfil inválido.';
        $exists = Database::fetch('SELECT id FROM usuarios WHERE email = ? AND id <> ?', [$email, $id]);
        if ($exists) $errors[] = 'E-mail já cadastrado.';

        if ($errors !== []) {
            set_old($request->all());
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect($id > 0 ? '/usuarios/' . $id . '/editar' : '/usuarios/novo');
        }

        $data = [
            'nome' => $nome,
            'email' => $email,
            'perfil_id' => $perfil,
            'ativo' => $request->has('ativo') ? 1 : 0,
            'lgpd_consentimento_at' => ($id === 0 ? date('Y-m-d H:i:s') : null),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($senha !== '') {
            $data['senha'] = password_hash($senha, PASSWORD_ARGON2ID);
        }
        if ($id > 0) {
            unset($data['lgpd_consentimento_at']);
        }

        $savedId = Database::transaction(static function () use ($id, $data, $permissoes): int {
            if ($id > 0) {
                Database::updateTable('usuarios', $id, $data);
            } else {
                Database::query(
                    'INSERT INTO usuarios (nome, email, senha, perfil_id, ativo, lgpd_consentimento_at, created_at)
                     VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                    [$data['nome'], $data['email'], $data['senha'], $data['perfil_id'], $data['ativo']]
                );
                $id = (int) Database::pdo()->lastInsertId();
            }
            Database::query('DELETE FROM usuario_permissao WHERE usuario_id = ?', [$id]);
            foreach (array_unique(array_map('intval', $permissoes)) as $permissionId) {
                if (Database::fetch('SELECT id FROM permissoes WHERE id = ?', [$permissionId])) {
                    Database::query('INSERT INTO usuario_permissao (usuario_id, permissao_id) VALUES (?, ?)', [$id, $permissionId]);
                }
            }
            return $id;
        });

        Audit::registrar($savedId !== $id ? 'criar' : 'editar', 'usuarios', 'usuarios', $savedId, ['perfil_id' => $perfil]);
        $this->flash('Usuário salvo com sucesso.');
        clear_old();
        $this->redirect('/usuarios');
    }

    public function alternar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('usuarios', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/usuarios');
        }
        if ($id === (int) (\App\Core\Auth::id() ?? 0)) {
            $this->flash('Você não pode desativar seu próprio usuário.', 'danger');
            $this->redirect('/usuarios');
        }
        Database::query('UPDATE usuarios SET ativo = 1 - ativo WHERE id = ?', [$id]);
        Audit::registrar('alternar_status', 'usuarios', 'usuarios', $id);
        $this->flash('Status do usuário alterado.');
        $this->redirect('/usuarios');
    }

    public function excluir(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('usuarios', 'excluir');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/usuarios');
        }
        if ($id === (int) (\App\Core\Auth::id() ?? 0)) {
            $this->flash('Você não pode excluir seu próprio usuário.', 'danger');
            $this->redirect('/usuarios');
        }
        try {
            Database::query('DELETE FROM usuarios WHERE id = ?', [$id]);
            Audit::registrar('excluir', 'usuarios', 'usuarios', $id);
            $this->flash('Usuário excluído.');
        } catch (\Throwable $e) {
            $this->flash('Não foi possível excluir: existem registros vinculados.', 'danger');
        }
        $this->redirect('/usuarios');
    }
}
