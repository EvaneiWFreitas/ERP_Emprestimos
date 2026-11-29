<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function user(): ?array
    {
        return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function login(string $email, string $senha): array
    {
        $user = Database::fetch('SELECT * FROM usuarios WHERE email = ? LIMIT 1', [mb_strtolower(trim($email))]);
        if (!$user || !$user['ativo']) {
            throw new \RuntimeException('Usuário ou senha inválidos.');
        }

        if (!empty($user['bloqueado_ate']) && strtotime((string) $user['bloqueado_ate']) > time()) {
            throw new \RuntimeException('Usuário temporariamente bloqueado por tentativas inválidas.');
        }

        if (!password_verify($senha, (string) $user['senha'])) {
            $attempts = (int) $user['tentativas_falha'] + 1;
            $limit = max(1, (int) config('tentativas_login', '5'));
            $block = null;
            if ($attempts >= $limit) {
                $block = date('Y-m-d H:i:s', time() + 60 * max(1, (int) config('bloqueio_minutos', '15')));
                $attempts = 0;
            }
            Database::query('UPDATE usuarios SET tentativas_falha = 0, bloqueado_ate = ? WHERE id = ?', [$block, $user['id']]);
            Audit::registrar('login_falha', 'seguranca', 'usuarios', (int) $user['id'], ['email' => $email]);
            throw new \RuntimeException('Usuário ou senha inválidos.');
        }

        Database::query('UPDATE usuarios SET tentativas_falha = 0, bloqueado_ate = NULL, ultimo_acesso = NOW() WHERE id = ?', [$user['id']]);
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => (int) $user['id'],
            'nome' => $user['nome'],
            'email' => $user['email'],
            'perfil_id' => (int) $user['perfil_id'],
        ];
        $_SESSION['_login_at'] = time();
        unset($_SESSION['_permissoes'], $_SESSION['_admin']);
        Audit::registrar('login', 'seguranca', 'usuarios', (int) $user['id']);
        return $_SESSION['usuario'];
    }

    public static function logout(): void
    {
        if (self::id() !== null) {
            Audit::registrar('logout', 'seguranca', 'usuarios', self::id());
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function can(string $modulo, string $acao): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }

        if (!isset($_SESSION['_permissoes'])) {
            $profile = Database::fetch('SELECT nome FROM perfis WHERE id = ?', [$user['perfil_id']]);
            $_SESSION['_admin'] = ($profile['nome'] ?? '') === 'Administrador geral';
            $perms = Database::fetchAll(
                'SELECT DISTINCT p.modulo, p.acao FROM permissoes p
                 INNER JOIN perfil_permissao pp ON pp.permissao_id = p.id AND pp.perfil_id = ?
                 UNION
                 SELECT DISTINCT p2.modulo, p2.acao FROM permissoes p2
                 INNER JOIN usuario_permissao up ON up.permissao_id = p2.id AND up.usuario_id = ?',
                [$user['perfil_id'], $user['id']]
            );
            $_SESSION['_permissoes'] = array_map(fn($p) => $p['modulo'] . ':' . $p['acao'], $perms);
        }

        if (!empty($_SESSION['_admin'])) {
            return true;
        }

        return in_array($modulo . ':' . $acao, $_SESSION['_permissoes'] ?? [], true);
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function verifyCsrf(string $token): bool
    {
        return $token !== '' && hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token);
    }
}
