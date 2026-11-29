<?php
/** @var string $conteudo */
/** @var string $titulo */
/** @var array|null $usuario */
/** @var array<int,array{tipo:string,mensagem:string}> $flash */
$primary = e(config('cor_primaria', '#0d3b66'));
$secondary = e(config('cor_secundaria', '#1f7a8c'));
$accent = e(config('cor_acento', '#e9b949'));
$nomeSistema = e(config('site_titulo', config('empresa_nome_fantasia', 'ERP Empréstimos')));
$logo = (string) config('logo_path', '');
$favicon = (string) config('favicon_path', '');
$notificacoes = 0;
try {
    $notificacoes = (int) \App\Core\Database::scalar('SELECT COUNT(*) FROM notificacoes WHERE lida = 0 AND (usuario_id IS NULL OR usuario_id = ?)', [\App\Core\Auth::id() ?? 0]);
} catch (Throwable $e) {
    $notificacoes = 0;
}
?>
<!doctype html>
<html lang="pt-br" data-bs-theme="<?= e(config('modo_padrao', 'light')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Core\Auth::csrfToken()) ?>">
    <title><?= e($titulo) ?> - <?= $nomeSistema ?></title>
    <?php if ($favicon !== ''): ?><link rel="icon" href="<?= e(asset($favicon)) ?>"><?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
    <style>
        :root { --erp-primary: <?= $primary ?>; --erp-secondary: <?= $secondary ?>; --erp-accent: <?= $accent ?>; }
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <?php if ($logo !== ''): ?>
                <img src="<?= e(asset($logo)) ?>" alt="Logo" class="brand-img">
            <?php else: ?>
                <i class="bi bi-bank2 fs-3 me-2"></i>
            <?php endif; ?>
            <span><?= $nomeSistema ?></span>
        </div>
        <nav class="sidebar-nav">
            <?php
            $menu = [
                ['/dashboard', 'bi-speedometer2', 'Dashboard', true],
                ['/clientes', 'bi-people', 'Clientes', can('clientes', 'ver')],
                ['/lgpd', 'bi-shield-lock', 'LGPD', can('lgpd', 'ver')],
                ['/solicitacoes', 'bi-inbox', 'Solicitações', can('solicitacoes', 'ver')],
                ['/contratacoes-online', 'bi-chat-square-text', 'Contratações online', can('solicitacoes', 'ver')],
                ['/analises', 'bi-clipboard-data', 'Análise de crédito', can('analise', 'ver')],
                ['/emprestimos', 'bi-cash-stack', 'Empréstimos', can('emprestimos', 'ver')],
                ['/parcelas', 'bi-calendar-check', 'Parcelas', can('parcelas', 'ver')],
                ['/pagamentos', 'bi-receipt', 'Recebimentos', can('pagamentos', 'ver')],
                ['/contratos', 'bi-file-earmark-text', 'Contratos', can('contratos', 'ver')],
                ['/aditivos', 'bi-file-earmark-diff', 'Aditivos', can('contratos', 'editar')],
                ['/cobrancas', 'bi-telephone-forward', 'Cobrança', can('cobrancas', 'ver')],
                ['/renegociacoes', 'bi-arrow-repeat', 'Renegociações', can('renegociacoes', 'ver')],
                ['/financeiro', 'bi-wallet2', 'Financeiro', can('financeiro', 'ver')],
                ['/relatorios', 'bi-bar-chart-line', 'Relatórios', can('relatorios', 'ver')],
                ['/gerenciar/produtos', 'bi-tags', 'Produtos e taxas', can('configuracoes', 'ver')],
                ['/site-admin', 'bi-globe', 'Site público', can('site', 'ver')],
                ['/site-admin/identidade', 'bi-palette', 'Identidade do site', can('site', 'ver')],
                ['/usuarios', 'bi-person-badge', 'Usuários', can('usuarios', 'ver')],
                ['/configuracoes', 'bi-gear', 'Configurações', can('configuracoes', 'ver')],
                ['/licenciamento', 'bi-key', 'Licenciamento do sistema', can('licenciamento', 'ver')],
                ['/auditoria', 'bi-shield-check', 'Auditoria', can('auditoria', 'ver')],
                ['/backup', 'bi-download', 'Backups', can('backup', 'criar')],
            ];
            $current = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
            foreach ($menu as [$link, $icon, $label, $visible]):
                if (!$visible) continue;
                $active = str_starts_with($current, base_url($link)) ? ' active' : '';
                ?>
                <a href="<?= e(base_url($link)) ?>" class="sidebar-link<?= $active ?>"><i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <button class="btn btn-sm border-0 d-lg-none" id="menuToggle" aria-label="Abrir menu"><i class="bi bi-list fs-4"></i></button>
            <span class="fw-semibold d-none d-md-inline"><?= e($titulo) ?></span>
            <div class="ms-auto d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary" id="themeToggle" title="Claro / escuro"><i class="bi bi-moon-stars"></i></button>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-primary position-relative" data-bs-toggle="dropdown" title="Notificações">
                        <i class="bi bi-bell"></i>
                        <?php if ($notificacoes > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $notificacoes ?></span><?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-3" style="min-width:300px">
                        <h6 class="dropdown-header">Notificações</h6>
                        <?php if ($notificacoes === 0): ?><p class="text-muted small mb-0">Nenhuma notificação pendente.</p><?php else: ?>
                            <?php foreach (\App\Core\Database::fetchAll('SELECT titulo, mensagem, created_at FROM notificacoes WHERE lida = 0 AND (usuario_id IS NULL OR usuario_id = ?) ORDER BY id DESC LIMIT 5', [\App\Core\Auth::id() ?? 0]) as $n): ?>
                                <div class="border-bottom pb-2 mb-2"><strong class="small"><?= e($n['titulo']) ?></strong><div class="small text-muted"><?= e($n['mensagem']) ?></div></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <?= e($usuario['nome'] ?? '') ?></button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="<?= e(base_url('/perfil')) ?>"><i class="bi bi-person"></i> Meu perfil</a>
                        <form method="post" action="<?= e(base_url('/logout')) ?>"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Sair</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main class="content">
            <?php if (isset($_SESSION['_licenca']) && !$_SESSION['_licenca']['valida']): ?>
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Licença irregular: <?= e($_SESSION['_licenca']['motivo']) ?>
                    <a href="<?= e(base_url('/licenciamento')) ?>" class="alert-link">Regularizar</a></div>
            <?php endif; ?>
            <?php foreach ($flash as $message): ?>
                <div class="alert alert-<?= e($message['tipo']) ?> alert-dismissible fade show" role="alert">
                    <?= e($message['mensagem']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
            <?= $conteudo ?>
        </main>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
