<div class="container py-5">
<nav class="mb-3"><a href="<?= e(base_url('/site#home')) ?>">Início</a> / Notícias</nav>
<h1><?= e($noticia['titulo']) ?></h1>
<p class="text-muted"><?= e(data_br($noticia['publicada_em'] ?? $noticia['created_at'])) ?></p>
<?php if (!empty($noticia['imagem'])): ?><img src="<?= e(asset(ltrim($noticia['imagem'], '/'))) ?>" class="img-fluid mb-3" alt="<?= e($noticia['titulo']) ?>"><?php endif; ?>
<p class="lead"><?= e($noticia['resumo'] ?? '') ?></p>
<div><?= $noticia['conteudo'] ?></div>
</div>
