<?php

declare(strict_types=1);

session_name('ERPINSTALL');
session_start();

$root = dirname(__DIR__);
$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = rtrim(str_replace('/install/index.php', '', $scriptPath), '/');
if ($baseUrl === '' || $baseUrl === '.') {
    $baseUrl = '';
}

require $root . '/vendor/autoload.php';

$locked = is_file($root . '/storage/installed.lock');
$step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
$error = '';
$ok = [];
if (empty($_SESSION['_token'])) {
    $_SESSION['_token'] = bin2hex(random_bytes(24));
}

$requiredExtensions = ['pdo_mysql', 'mbstring', 'openssl', 'bcmath', 'json', 'zip'];
foreach ($requiredExtensions as $extension) {
    $ok[$extension] = extension_loaded($extension);
}
$phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
$dirsOk = true;
foreach (['storage/logs', 'storage/backups', 'storage/contracts', 'storage/documents', 'storage/licensing', 'public/assets/uploads'] as $dir) {
    if (!is_dir($root . '/' . $dir) && !mkdir($root . '/' . $dir, 0775, true) && !is_dir($root . '/' . $dir)) {
        $dirsOk = false;
    }
}
$writable = is_writable($root) && is_writable($root . '/storage') && is_writable($root . '/config');

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function splitSql(string $sql): array
{
    $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
    return array_values(array_filter(array_map('trim', explode(';', $sql)), fn($s) => $s !== ''));
}

if ($locked) {
    http_response_code(403);
}

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $token = (string) ($_POST['_token'] ?? '');
    if (!hash_equals((string) ($_SESSION['_token'] ?? ''), $token)) {
        $error = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dbHost = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $dbPort = trim((string) ($_POST['db_port'] ?? '3306'));
        $dbName = trim((string) ($_POST['db_name'] ?? 'erp_emprestimos'));
        $dbUser = trim((string) ($_POST['db_user'] ?? 'root'));
        $dbPass = (string) ($_POST['db_pass'] ?? '');
        $adminNome = trim((string) ($_POST['admin_nome'] ?? ''));
        $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
        $adminSenha = (string) ($_POST['admin_senha'] ?? '');
        $empresa = trim((string) ($_POST['empresa'] ?? ''));
        $licencaLocal = filter_var($_POST['licenca_local'] ?? '0', FILTER_VALIDATE_BOOLEAN);

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            $error = 'Nome do banco inválido (use letras, números e sublinhado).';
        } elseif (mb_strlen($adminNome) < 3 || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($adminSenha) < 8) {
            $error = 'Informe nome (mín. 3), e-mail válido e senha com pelo menos 8 caracteres.';
        } else {
            try {
                $pdo = new PDO(
                    "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
                    $dbUser,
                    $dbPass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
                );
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$dbName}`");

                foreach (splitSql((string) file_get_contents($root . '/database/erp_emprestimos.sql')) as $statement) {
                    $pdo->exec($statement);
                }
                foreach (splitSql((string) file_get_contents($root . '/database/seeds/seed_inicial.sql')) as $statement) {
                    $pdo->exec($statement);
                }

                $pdo->prepare('INSERT INTO usuarios (nome, email, senha, perfil_id, ativo, lgpd_consentimento_at, created_at) VALUES (?, ?, ?, 1, 1, NOW(), NOW())')
                    ->execute([$adminNome, mb_strtolower($adminEmail), password_hash($adminSenha, PASSWORD_ARGON2ID)]);

                if ($empresa !== '') {
                    $pdo->prepare('UPDATE configuracoes SET valor = ? WHERE chave IN (?, ?)')
                        ->execute([$empresa, 'empresa_razao_social', 'empresa_nome_fantasia']);
                }

                $appKey = bin2hex(random_bytes(32));
                $env = "# Gerado pelo instalador em " . date('c') . "\n"
                    . "APP_ENV=production\nAPP_DEBUG=false\nAPP_KEY={$appKey}\n"
                    . "DB_HOST={$dbHost}\nDB_PORT={$dbPort}\nDB_NAME={$dbName}\nDB_USER={$dbUser}\nDB_PASS={$dbPass}\n"
                    . "LICENSE_PRIVATE_KEY=\n"
                    . 'LICENSE_LOCAL_SIGNING=' . ($licencaLocal ? 'true' : 'false') . "\n";
                file_put_contents($root . '/.env', $env, LOCK_EX);
                chmod($root . '/.env', 0600);

                define('ROOT_PATH', $root . DIRECTORY_SEPARATOR);
                require_once $root . '/app/Core/Env.php';
                \App\Core\Env::load($root . '/.env');
                require_once $root . '/app/Core/Database.php';
                \App\Core\Database::resetForInstaller($pdo);
                require_once $root . '/app/Helpers/functions.php';
                require_once $root . '/app/Services/LicenseService.php';
                require_once $root . '/app/Services/LegalComplianceService.php';
                require_once $root . '/app/Services/MathService.php';
                $dadosLicenca = [
                    'proprietario' => $adminNome,
                    'empresa_licenciada' => $empresa !== '' ? $empresa : 'Empresa Demonstração LTDA',
                    'cnpj' => '00.000.000/0001-00',
                    'dias' => 30,
                ];
                if ($licencaLocal) {
                    \App\Services\LicenseService::issue($dadosLicenca);
                } else {
                    $chaveLicenca = 'ERP-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)))
                        . '-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
                    $pdo->prepare(
                        'INSERT INTO licencas (proprietario, empresa_licenciada, cnpj, chave, installation_id,
                         data_ativacao, data_vencimento, dias_contratados, status, assinatura, email_suporte, created_at)
                         VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 30,
                                 \'PENDENTE\', \'\', ?, NOW())'
                    )->execute([
                        $dadosLicenca['proprietario'],
                        $dadosLicenca['empresa_licenciada'],
                        $dadosLicenca['cnpj'],
                        $chaveLicenca,
                        bin2hex(random_bytes(10)),
                        'suporte@exemplo.local',
                    ]);
                }

                file_put_contents($root . '/storage/installed.lock', "Instalado em " . date('c') . "\nChave: " . hash('sha256', $appKey) . "\n", LOCK_EX);
                $step = 3;
            } catch (Throwable $e) {
                error_log('Erro no instalador: ' . $e->getMessage());
                $error = 'Falha na instalação: ' . $e->getMessage();
            }
        }
    }
}

if ($step === 1) {
    $_SESSION['_token'] = bin2hex(random_bytes(24));
}
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalação - ERP Empréstimos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f2f5f9; font-family: system-ui, sans-serif; }
        .install-card { max-width: 860px; margin: 48px auto; box-shadow: 0 14px 40px rgba(13,59,102,.12); border: none; }
        .brand { color: #0d3b66; font-weight: 700; }
        code { font-size: .9rem; }
    </style>
</head>
<body>
<div class="card install-card">
    <div class="card-header bg-white border-bottom py-3">
        <span class="brand fs-4">ERP Empréstimos</span>
        <span class="text-muted float-end">Instalação</span>
    </div>
    <div class="card-body p-4">
<?php if ($locked): ?>
        <div class="alert alert-warning">
            <h4>Instalação já concluída</h4>
            <p>O instalador foi bloqueado definitivamente para proteger os dados. Acesse o <a href="<?= h($baseUrl) ?>/login">painel administrativo</a>.</p>
        </div>
<?php elseif ($step === 3): ?>
        <div class="alert alert-success">
            <h4>Instalação concluída</h4>
            <p>Banco criado, tabelas e parâmetros carregados, administrador cadastrado e licença de 30 dias emitida.</p>
            <a class="btn btn-primary" href="<?= h($baseUrl) ?>/login">Acessar o painel</a>
        </div>
<?php else: ?>
        <h4 class="mb-3">Etapa <?= $step ?> de 2</h4>
        <ul class="nav nav-pills mb-4">
            <li class="nav-item"><span class="nav-link <?= $step === 1 ? 'active' : '' ?>">1. Requisitos</span></li>
            <li class="nav-item"><span class="nav-link <?= $step === 2 ? 'active' : '' ?>">2. Banco e administrador</span></li>
        </ul>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<?php if ($step === 1): ?>
        <table class="table table-sm align-middle">
            <tr><th>Versão do PHP</th><td><?= h(PHP_VERSION) ?></td><td><?= $phpOk ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">PHP 8.2+ necessário</span>' ?></td></tr>
            <?php foreach ($ok as $ext => $loaded): ?>
            <tr><th>Extensão <?= h($ext) ?></th><td><?= $loaded ? 'Carregada' : 'Ausente' ?></td><td><?= $loaded ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Instale no php.ini</span>' ?></td></tr>
            <?php endforeach; ?>
            <tr><th>Diretórios graváveis</th><td><?= $dirsOk && $writable ? 'Sim' : 'Não' ?></td><td><?= $dirsOk && $writable ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Ajuste permissões</span>' ?></td></tr>
        </table>
        <?php if ($phpOk && $dirsOk && $writable && !in_array(false, $ok, true)): ?>
            <a href="<?= h($baseUrl) ?>/install/?step=2" class="btn btn-primary">Continuar</a>
        <?php else: ?>
            <div class="alert alert-danger">Corrija os requisitos acima antes de continuar. Após alterar o php.ini, reinicie o Apache.</div>
        <?php endif; ?>
<?php else: ?>
        <form method="post">
            <input type="hidden" name="_token" value="<?= h((string) ($_SESSION['_token'] ?? '')) ?>">
            <h5 class="mt-3">Banco de dados</h5>
            <div class="row g-3">
                <div class="col-md-8"><label class="form-label">Host</label><input class="form-control" name="db_host" value="127.0.0.1" required></div>
                <div class="col-md-4"><label class="form-label">Porta</label><input class="form-control" name="db_port" value="3306" required></div>
                <div class="col-md-6"><label class="form-label">Banco</label><input class="form-control" name="db_name" value="erp_emprestimos" required></div>
                <div class="col-md-6"><label class="form-label">Usuário</label><input class="form-control" name="db_user" value="root" required></div>
                <div class="col-12"><label class="form-label">Senha do banco</label><input class="form-control" type="password" name="db_pass" value=""></div>
            </div>
            <h5 class="mt-4">Primeiro administrador e empresa</h5>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nome do administrador</label><input class="form-control" name="admin_nome" required minlength="3"></div>
                <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="admin_email" required></div>
                <div class="col-md-6"><label class="form-label">Senha (mín. 8 caracteres)</label><input class="form-control" type="password" name="admin_senha" required minlength="8"></div>
                <div class="col-md-6"><label class="form-label">Nome da empresa</label><input class="form-control" name="empresa" required></div>
            </div>
            <div class="form-text mt-2">Por padrão, a licença fica pendente até ser assinada pelo servidor central do proprietário. Nenhum dado financeiro fictício será criado.</div>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="licenca_local" id="licenca_local" value="1">
                <label class="form-check-label" for="licenca_local">Emitir licença local de demonstração (gera chave privada apenas neste servidor)</label>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Instalar sistema</button>
                <a class="btn btn-outline-secondary" href="<?= h($baseUrl) ?>/install/?step=1">Voltar</a>
            </div>
        </form>
<?php endif; ?>
<?php endif; ?>
    </div>
</div>
</body>
</html>
