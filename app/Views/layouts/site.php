<?php
use App\Core\Auth;

$cfgSite = $configSite ?? [];
$siteTitulo = (string) ($cfgSite['site_titulo'] ?? config('site_titulo', 'ERP Empréstimos'));
$siteDescricao = (string) ($cfgSite['site_descricao'] ?? config('site_descricao', 'Crédito com transparência e segurança'));
$logoPath = (string) ($cfgSite['logo_path'] ?? config('logo_path', ''));
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? $siteTitulo) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="site-body">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
<div class="container">
<a class="navbar-brand fw-bold" href="<?= e(base_url('/site')) ?>"><?php if ($logoPath !== ''): ?><img src="<?= e(asset($logoPath)) ?>" alt="<?= e($siteTitulo) ?>" style="max-height:40px"><?php else: ?><?= e($siteTitulo) ?><?php endif; ?></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSite"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="navSite">
<ul class="navbar-nav ms-auto">
<?php foreach (($menu ?? []) as $item): ?>
<?php $link = (string) $item['link']; ?>
<?php if (str_starts_with($link, '#')) $link = '/site' . $link; ?>
<?php if (!preg_match('/^(https?:\/\/|mailto:|\/|#)/i', $link)) $link = '#'; ?>
<li class="nav-item"><a class="nav-link" href="<?= e(preg_match('/^https?:\/\//i', $link) ? $link : base_url($link)) ?>"><?= e($item['rotulo']) ?></a></li>
<?php endforeach; ?>
<li class="nav-item"><a class="nav-link" href="<?= e(base_url('/site#simulador')) ?>">Simular</a></li>
<li class="nav-item"><a class="nav-link" href="<?= e(base_url('/site#contato')) ?>">Contato</a></li>
<?php if (Auth::check()): ?><li class="nav-item"><a class="nav-link" href="<?= e(base_url('/dashboard')) ?>">Painel</a></li><?php else: ?><li class="nav-item"><a class="nav-link" href="<?= e(base_url('/login')) ?>">Área restrita</a></li><?php endif; ?>
</ul>
</div>
</div>
</nav>
<main>
<?php foreach (($flash ?? []) as $msg): ?><div class="container mt-3"><div class="alert alert-<?= e($msg['tipo']) ?>"><?= e($msg['mensagem']) ?></div></div><?php endforeach; ?>
<?= $conteudo ?? '' ?>
</main>
<footer class="bg-dark text-white py-4 mt-5">
<div class="container"><div class="row"><div class="col-md-6"><h5><?= e($siteTitulo) ?></h5><p class="mb-0"><?= e($siteDescricao) ?></p></div><div class="col-md-6 text-md-end"><a class="text-white d-block" href="<?= e(base_url('/site/pagina/sobre')) ?>">Sobre</a><a class="text-white d-block" href="<?= e(base_url('/site/pagina/privacidade')) ?>">Privacidade</a></div></div></div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
