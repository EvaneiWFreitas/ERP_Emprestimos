<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\LicenseService;
use App\Services\MailService;

final class AuthController extends Controller
{
    public function loginForm(Request $request): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $this->view('admin/login', ['titulo' => 'Entrar'], 'auth');
    }

    public function login(Request $request): void
    {
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/login');
        }
        try {
            Auth::login((string) $request->input('email', ''), (string) $request->input('senha', ''));
            $this->redirect('/dashboard');
        } catch (\Throwable $e) {
            set_old(['email' => $request->input('email', '')]);
            $this->flash($e->getMessage(), 'danger');
            $this->redirect('/login');
        }
    }

    public function recuperarForm(Request $request): void
    {
        $this->view('admin/recuperar', ['titulo' => 'Recuperar senha'], 'auth');
    }

    public function recuperar(Request $request): void
    {
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/recuperar');
        }
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $user = Database::fetch('SELECT id, nome FROM usuarios WHERE email = ? AND ativo = 1', [$email]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            Database::query(
                'INSERT INTO recuperacoes_senha (usuario_id, token_hash, expira_em, ip, created_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), ?, NOW())',
                [(int) $user['id'], hash('sha256', $token), $request->ip()]
            );
            $link = base_url('/redefinir/' . $token);
            $html = "<p>Olá, " . e($user['nome']) . ".</p><p>Recebemos uma solicitação de redefinição de senha.</p>"
                . "<p><a href=\"" . e($link) . "\">Redefinir senha</a></p><p>Este link expira em 30 minutos.</p>";
            if (!MailService::send($email, 'Redefinição de senha - ' . config('site_titulo', 'ERP Empréstimos'), $html)) {
                error_log('Recuperação solicitada, mas e-mail não enviado para ' . $email);
            }
            Audit::registrar('recuperacao_senha', 'seguranca', 'usuarios', (int) $user['id']);
        }
        $this->flash('Se o e-mail estiver cadastrado, as instruções foram enviadas.', 'success');
        $this->redirect('/login');
    }

    public function redefinirForm(Request $request): void
    {
        $token = (string) $request->param('token', '');
        $row = Database::fetch(
            'SELECT r.id FROM recuperacoes_senha r WHERE r.token_hash = ? AND r.usado = 0 AND r.expira_em > NOW() ORDER BY r.id DESC LIMIT 1',
            [hash('sha256', $token)]
        );
        if (!$row) {
            $this->flash('Link inválido ou expirado.', 'danger');
            $this->redirect('/login');
        }
        $this->view('admin/redefinir', ['titulo' => 'Nova senha', 'token' => $token], 'auth');
    }

    public function redefinir(Request $request): void
    {
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/login');
        }
        $token = (string) $request->input('token', '');
        $senha = (string) $request->input('senha', '');
        if (mb_strlen($senha) < 8) {
            $this->flash('A senha deve ter ao menos 8 caracteres.', 'danger');
            $this->redirect('/redefinir/' . $token);
        }
        $row = Database::fetch(
            'SELECT usuario_id FROM recuperacoes_senha WHERE token_hash = ? AND usado = 0 AND expira_em > NOW() ORDER BY id DESC LIMIT 1',
            [hash('sha256', $token)]
        );
        if (!$row) {
            $this->flash('Link inválido ou expirado.', 'danger');
            $this->redirect('/login');
        }
        Database::transaction(static function () use ($row, $senha, $token): void {
            Database::query('UPDATE usuarios SET senha = ?, tentativas_falha = 0, bloqueado_ate = NULL WHERE id = ?', [password_hash($senha, PASSWORD_ARGON2ID), $row['usuario_id']]);
            Database::query('UPDATE recuperacoes_senha SET usado = 1 WHERE token_hash = ?', [hash('sha256', $token)]);
        });
        Audit::registrar('senha_redefinida', 'seguranca', 'usuarios', (int) $row['usuario_id']);
        $this->flash('Senha atualizada. Faça login.', 'success');
        $this->redirect('/login');
    }

    public function logout(Request $request): void
    {
        if ($this->validateCsrf($request)) {
            Auth::logout();
        }
        $this->redirect('/login');
    }

    public function perfil(Request $request): void
    {
        $user = Database::fetch('SELECT u.*, p.nome AS perfil FROM usuarios u JOIN perfis p ON p.id = u.perfil_id WHERE u.id = ?', [Auth::id()]);
        $this->view('admin/perfil', [
            'titulo' => 'Meu perfil',
            'usuario' => array_merge(Auth::user() ?? [], $user ?? []),
            'licenca' => LicenseService::validate(),
        ]);
    }

    public function alterarSenha(Request $request): void
    {
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/perfil');
        }
        $atual = (string) $request->input('senha_atual', '');
        $nova = (string) $request->input('senha_nova', '');
        $user = Database::fetch('SELECT senha FROM usuarios WHERE id = ?', [Auth::id()]);
        if (!$user || !password_verify($atual, (string) $user['senha'])) {
            $this->flash('Senha atual incorreta.', 'danger');
        } elseif (mb_strlen($nova) < 8) {
            $this->flash('A nova senha deve ter ao menos 8 caracteres.', 'danger');
        } else {
            Database::query('UPDATE usuarios SET senha = ? WHERE id = ?', [password_hash($nova, PASSWORD_ARGON2ID), Auth::id()]);
            Audit::registrar('alterar_senha', 'seguranca', 'usuarios', Auth::id());
            $this->flash('Senha alterada com sucesso.');
        }
        $this->redirect('/perfil');
    }
}
