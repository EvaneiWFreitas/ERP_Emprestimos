<?php
$cfg = $configSite ?? [];
$vantagens = array_filter(array_map('trim', explode('|', (string) ($cfg['site_texto_vantagens'] ?? ''))));
$etapas = array_filter(array_map('trim', explode('|', (string) ($cfg['site_texto_como_funciona'] ?? ''))));
?>
<div id="home">
<?php if (!empty($cfg['site_secao_banner']) && $banners !== []): ?>
<div id="siteBanner" class="carousel slide" data-bs-ride="carousel"><div class="carousel-inner">
<?php foreach ($banners as $i => $b): ?>
<div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
<?php if (!empty($b['imagem'])): ?><img src="<?= e(asset(ltrim($b['imagem'], '/'))) ?>" class="d-block w-100" alt="<?= e($b['titulo']) ?>"><?php endif; ?>
<div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded p-3"><h2><?= e($b['titulo']) ?></h2><p><?= e($b['subtitulo'] ?? '') ?></p></div>
</div>
<?php endforeach; ?>
</div></div>
<?php endif; ?>
<div class="bg-dark text-white py-5 text-center"><h1 class="display-5"><?= e($cfg['site_titulo'] ?? 'ERP Empréstimos') ?></h1><p class="lead mb-0"><?= e($cfg['site_descricao'] ?? '') ?></p></div>
</div>
<div class="container py-5">
<?php if (!empty($cfg['site_secao_sobre'])): ?>
<section class="mb-5"><h2 class="h4">Sobre</h2><p><?= e($cfg['site_texto_sobre'] ?? '') ?></p></section>
<?php endif; ?>
<section id="servicos">
<div id="produtos" class="mb-4"><h2 class="h4">Produtos e serviços</h2><div class="row g-4">
<?php if (!empty($cfg['site_secao_produtos'])): ?>
<?php foreach ($produtos as $p): ?>
<div class="col-md-4"><div class="card h-100 shadow-sm"><div class="card-body"><span class="badge bg-success">Validação jurídica concluída</span><h3 class="h5 mt-2"><?= e($p['nome']) ?></h3><p class="text-muted"><?= e($p['descricao_site'] ?? '') ?></p><ul class="list-unstressed small"><li>Valor: <?= e(money($p['valor_min'])) ?> a <?= e(money($p['valor_max'])) ?></li><li>Prazo: <?= (int) $p['prazo_min'] ?> a <?= (int) $p['prazo_max'] ?> parcelas</li><li>Método: <?= e($p['metodo']) ?></li></ul><a href="<?= e(base_url('/site#simulador')) ?>" class="btn btn-outline-primary">Simular</a></div></div></div>
<?php endforeach; ?>
<?php if ($produtos === []): ?><div class="col-12"><div class="alert alert-info">Produtos disponíveis para simulação serão publicados após validação jurídica.</div></div><?php endif; ?>
<?php else: ?><div class="col-12"><p class="text-muted">Produtos e serviços indisponíveis no momento.</p></div><?php endif; ?>
</div></div>
<?php if (!empty($cfg['site_secao_simulador'])): ?>
<div id="simulador" class="card card-erp mt-5"><div class="card-header"><h2 class="h4 mb-0">Simulador de crédito</h2></div><div class="card-body">
<form method="post" action="<?= e(base_url('/site/simular')) ?>"><?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Produto</label><select name="produto_id" class="form-select" required><?php foreach ($produtos as $p): ?><option value="<?= e($p['id']) ?>"><?= e($p['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Valor desejado</label><input type="number" step="0.01" name="valor" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">Parcelas</label><input type="number" name="parcelas" class="form-control" value="12" required></div>
<div class="col-auto"><button class="btn btn-primary mt-4">Simular</button></div>
</div></form>
<?php if ($simulacao): ?>
<div class="alert alert-success mt-4"><strong><?= e($simulacao['entrada']['produto']['nome']) ?></strong> · parcela estimada de <strong><?= e(money($simulacao['parcela'])) ?></strong> em <?= (int) $simulacao['entrada']['parcelas'] ?>x · total <?= e(money($simulacao['total'])) ?>. Valores simulados não constituem proposta de crédito.</div>
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>#</th><th>Vencimento</th><th>Principal</th><th>Juros</th><th>Parcela</th></tr></thead><tbody><?php foreach ($simulacao['tabela'] as $p): ?><tr><td><?= e($p['numero']) ?></td><td><?= e(data_br($p['vencimento'])) ?></td><td><?= e(money($p['principal'])) ?></td><td><?= e(money($p['juros'])) ?></td><td><?= e(money($p['valor'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</div></div>
<?php else: ?><div id="simulador"></div><?php endif; ?>
</section>
<section id="vantagens" class="mt-5">
<?php if (!empty($cfg['site_secao_vantagens'])): ?><h2 class="h4">Vantagens</h2><ul class="list-unstyled"><?php foreach ($vantagens as $vantagem): ?><li><?= e($vantagem) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<section id="como-funciona" class="mt-5">
<?php if (!empty($cfg['site_secao_como_funciona'])): ?><h2 class="h4">Como funciona</h2><ol><?php foreach ($etapas as $etapa): ?><li><?= e($etapa) ?></li><?php endforeach; ?></ol><?php endif; ?>
</section>
<div class="row g-4 mt-4">
<div class="col-lg-8">
<section id="noticias">
<?php if (!empty($cfg['site_secao_noticias'])): ?>
<h2>Notícias</h2>
<?php foreach ($noticias as $n): ?><article class="mb-3"><h3 class="h5"><a href="<?= e(base_url('/site/noticia/' . $n['slug'])) ?>"><?= e($n['titulo']) ?></a></h3><p class="text-muted mb-1 small"><?= e(data_br($n['publicada_em'] ?? $n['created_at'])) ?></p><p><?= e($n['resumo'] ?? '') ?></p></article><?php endforeach; ?>
<?php if ($noticias === []): ?><p class="text-muted">Nenhuma notícia publicada.</p><?php endif; ?>
<?php endif; ?>
</section>
<?php if (!empty($cfg['site_secao_faq'])): ?>
<h2 class="mt-5">Perguntas frequentes</h2>
<div class="accordion" id="faqSite"><?php foreach ($faq as $i => $f): ?><div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= e($i) ?>"><?= e($f['pergunta']) ?></button></h2><div id="faq<?= e($i) ?>" class="accordion-collapse collapse" data-bs-parent="#faqSite"><div class="accordion-body"><?= e($f['resposta']) ?></div></div></div><?php endforeach; ?></div>
<?php if ($faq === []): ?><p class="text-muted">Nenhuma pergunta cadastrada.</p><?php endif; ?>
<?php endif; ?>
</div>
<div class="col-lg-4">
<?php if (!empty($cfg['site_secao_depoimentos'])): ?>
<h2>Depoimentos</h2>
<?php foreach ($depoimentos as $d): ?><blockquote class="blockquote border-start border-primary ps-3 mb-3"><p class="mb-1">“<?= e($d['texto']) ?>”</p><footer class="blockquote-footer"><?= e($d['nome']) ?> <?= e($d['empresa'] ?? '') ?></footer></blockquote><?php endforeach; ?>
<?php if ($depoimentos === []): ?><p class="text-muted">Nenhum depoimento autorizado.</p><?php endif; ?>
<?php endif; ?>
<div id="contato" class="card card-erp mt-4">
<?php if (!empty($cfg['site_secao_contato'])): ?>
<div class="card-header">Fale conosco</div><div class="card-body">
<form method="post" action="<?= e(base_url('/site/contato')) ?>"><?= csrf_field() ?>
<input name="nome" class="form-control mb-2" placeholder="Nome *" required>
<input name="email" type="email" class="form-control mb-2" placeholder="E-mail *" required>
<input name="telefone" class="form-control mb-2" placeholder="Telefone">
<input name="assunto" class="form-control mb-2" placeholder="Assunto">
<textarea name="mensagem" class="form-control mb-2" rows="3" placeholder="Mensagem *" required minlength="10"></textarea>
<button class="btn btn-primary">Enviar mensagem</button>
</form>
</div>
<?php endif; ?>
</div>
</div>
</div>
<section class="mt-5 small text-muted">
<p class="mb-1"><strong>Aviso legal:</strong> <?= e($cfg['aviso_legal'] ?? '') ?></p>
<p class="mb-1"><strong>Privacidade:</strong> <?= e($cfg['politica_privacidade'] ?? '') ?></p>
<p class="mb-0"><strong>Termos de uso:</strong> <?= e($cfg['termos_uso'] ?? '') ?></p>
</section>
</div>
