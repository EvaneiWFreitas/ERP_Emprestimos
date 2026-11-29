<?php
use App\Core\Auth;

$cfgSite = $configSite ?? [];
$siteTitulo = (string) ($cfgSite['site_titulo'] ?? config('site_titulo', 'ERP Empréstimos'));
$siteDescricao = (string) ($cfgSite['site_descricao'] ?? config('site_descricao', 'Crédito com transparência e segurança'));
$logoPath = (string) ($cfgSite['logo_path'] ?? config('logo_path', ''));
$faviconPath = (string) ($cfgSite['favicon_path'] ?? config('favicon_path', ''));
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? $siteTitulo) ?></title>
<?php if ($faviconPath !== ''): ?><link rel="icon" href="<?= e(asset($faviconPath)) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('css/site.css')) ?>" rel="stylesheet">
</head>
<body class="site-body">
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
<a class="navbar-brand" href="<?= e(base_url('/site')) ?>">
<?php if ($logoPath !== ''): ?><img src="<?= e(asset($logoPath)) ?>" alt="Logo <?= e($siteTitulo) ?>" class="navbar-brand-logo"><?php endif; ?>
<span class="navbar-brand-nome"><?= e($siteTitulo) ?></span>
</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSite" aria-controls="navSite" aria-expanded="false" aria-label="Abrir menu"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="navSite">
<ul class="navbar-nav ms-auto align-lg-center">
<?php foreach (($menu ?? []) as $item): ?>
<?php $rotulo = strtolower(trim((string) $item['rotulo'])); ?>
<?php if (in_array($rotulo, ['contato', 'notícias', 'noticias'], true)) continue; ?>
<?php $link = (string) $item['link']; ?>
<?php if (str_starts_with($link, '#')) $link = '/site' . $link; ?>
<?php if (!preg_match('/^(https?:\/\/|mailto:|\/|#)/i', $link)) $link = '#'; ?>
<li class="nav-item"><a class="nav-link" href="<?= e(preg_match('/^https?:\/\//i', $link) ? $link : base_url($link)) ?>"><?= e($item['rotulo']) ?></a></li>
<?php endforeach; ?>
<li class="nav-item"><a class="nav-link" href="<?= e(base_url('/site#contato')) ?>">Contato</a></li>
<li class="nav-item ms-lg-2"><a class="btn btn-cta btn-sm" href="<?= e(base_url('/site#contratacao')) ?>"><i class="bi bi-pencil-square me-1"></i>Contratar online</a></li>
<?php if (Auth::check()): ?><li class="nav-item ms-lg-3"><a class="nav-link fs-5" href="<?= e(base_url('/dashboard')) ?>" title="Área Administrativa" aria-label="Área Administrativa"><i class="bi bi-lock"></i></a></li><?php else: ?><li class="nav-item"><a class="nav-link small" href="<?= e(base_url('/login')) ?>">Área restrita</a></li><?php endif; ?>
</ul>
</div>
</div>
</nav>
<main>
<?php foreach (($flash ?? []) as $msg): ?><div class="container mt-3"><div class="alert alert-<?= e($msg['tipo']) ?>"><?= e($msg['mensagem']) ?></div></div><?php endforeach; ?>
<?= $conteudo ?? '' ?>
</main>
<footer class="site-footer">
<div class="container">
<div class="row g-4">
<div class="col-lg-5"><h5><?= e($siteTitulo) ?></h5><p class="mb-0"><?= e($siteDescricao) ?></p></div>
<div class="col-6 col-lg-2"><h6 class="text-white fw-bold">Navegação</h6><a href="<?= e(base_url('/site')) ?>">Início</a><br><a href="<?= e(base_url('/site#servicos')) ?>">Serviços</a><br><a href="<?= e(base_url('/site#simulador')) ?>">Simulador</a></div>
<div class="col-6 col-lg-2"><h6 class="text-white fw-bold">Institucional</h6><a href="<?= e(base_url('/site/pagina/sobre')) ?>">Sobre</a><br><a href="<?= e(base_url('/site/pagina/privacidade')) ?>">Privacidade</a><br><a href="<?= e(base_url('/site/pagina/termos')) ?>">Termos</a></div>
<div class="col-lg-3"><h6 class="text-white fw-bold">Atendimento</h6><a href="<?= e(base_url('/site#contato')) ?>">Fale conosco</a><br><a href="<?= e(base_url('/login')) ?>">Área Administrativa</a></div>
</div>
<div class="site-footer-bottom d-flex flex-wrap justify-content-between gap-2"><span>© <?= date('Y') ?> <?= e($siteTitulo) ?>. Todos os direitos reservados.</span><span>Crédito responsável com transparência.</span></div>
</div>
</footer>
<button type="button" class="btn-voltar-topo" title="Voltar ao topo" aria-label="Voltar ao topo"><i class="bi bi-arrow-up"></i></button>
<script>
(function () {
    var documento = document.getElementById('contratar_documento');
    var tipo = document.getElementById('contratar_tipo');
    if (!documento || !tipo) return;
    documento.addEventListener('input', function () {
        var digitos = documento.value.replace(/\D+/g, '');
        if (digitos.length === 14) tipo.value = 'PJ';
        if (digitos.length === 11) tipo.value = 'PF';
    });
})();
(function () {
    var botaoTopo = document.querySelector('.btn-voltar-topo');
    if (!botaoTopo) return;
    var alternar = function () {
        botaoTopo.classList.toggle('visivel', window.scrollY > 240);
    };
    window.addEventListener('scroll', alternar, { passive: true });
    alternar();
    botaoTopo.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
