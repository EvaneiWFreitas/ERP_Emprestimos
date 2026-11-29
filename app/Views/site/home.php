<?php
$cfg = $configSite ?? [];
$vantagens = array_filter(array_map('trim', explode('|', (string) ($cfg['site_texto_vantagens'] ?? ''))));
$etapas = array_filter(array_map('trim', explode('|', (string) ($cfg['site_texto_como_funciona'] ?? ''))));
$produtos = $produtos ?? [];
$produtosSimulaveis = array_values(array_filter($produtos, static fn(array $p): bool => !empty($p['_simulavel'])));
$iconesProduto = ['bi-cash-coin', 'bi-briefcase', 'bi-bar-chart-line', 'bi-wallet2'];
$iconesVantagem = ['bi-lightning-charge', 'bi-calendar-check', 'bi-chat-dots', 'bi-file-earmark-text', 'bi-shield-lock'];
?>
<section id="home" class="site-hero">
<div class="container">
<div class="row align-items-center g-4 g-lg-5">
<div class="col-lg-8">
<span class="hero-eyebrow"><i class="bi bi-stars"></i> Crédito responsável e transparente</span>
<h1><?= e($cfg['site_titulo'] ?? 'ERP Empréstimos') ?></h1>
<p class="lead"><?= e($cfg['site_descricao'] ?? '') ?></p>
<div class="hero-actions">
<a href="<?= e(base_url('/site#simulador')) ?>" class="btn btn-cta btn-lg"><i class="bi bi-calculator me-2"></i>Simular crédito</a>
<a href="<?= e(base_url('/site#contratacao')) ?>" class="btn btn-outline-light btn-lg"><i class="bi bi-pencil-square me-2"></i>Contratar online</a>
</div>
<div class="hero-trust">
<span><i class="bi bi-check2-circle me-1"></i>Análise ágil</span>
<span><i class="bi bi-check2-circle me-1"></i>Parcelas previsíveis</span>
<span><i class="bi bi-check2-circle me-1"></i>Contratos claros</span>
</div>
</div>
<?php if (!empty($cfg['site_secao_banner']) && $banners !== []): ?>
<div class="col-lg-4 mt-4 mt-lg-0">
<div id="siteBanner" class="carousel slide hero-banner-card" data-bs-ride="carousel" data-bs-interval="6000" aria-label="Destaques do site">
<div class="carousel-indicators">
<?php foreach ($banners as $i => $b): ?>
<button type="button" data-bs-target="#siteBanner" data-bs-slide-to="<?= (int) $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Ir para o destaque <?= (int) $i + 1 ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?>></button>
<?php endforeach; ?>
</div>
<div class="carousel-inner">
<?php foreach ($banners as $i => $b): ?>
<div class="carousel-item hero-banner-slide-<?= (int) $i % 3 ?> <?= $i === 0 ? 'active' : '' ?>">
<?php if (!empty($b['imagem'])): ?><img src="<?= e(asset(ltrim($b['imagem'], '/'))) ?>" class="d-block w-100" alt="<?= e($b['titulo']) ?>"><?php endif; ?>
<div class="hero-banner-caption"><h2><?= e($b['titulo']) ?></h2><p><?= e($b['subtitulo'] ?? '') ?></p><?php if (!empty($b['link'])): ?>
<?php $bannerLink = (string) $b['link']; ?>
<?php if (str_starts_with($bannerLink, '#')) $bannerLink = '/site' . $bannerLink; ?>
<?php if (!preg_match('/^(https?:\/\/|mailto:|\/|#)/i', $bannerLink)) $bannerLink = '#'; ?>
<a href="<?= e(preg_match('/^https?:\/\//i', $bannerLink) ? $bannerLink : base_url($bannerLink)) ?>" class="btn btn-sm btn-cta">Saiba mais</a>
<?php endif; ?></div>
</div>
<?php endforeach; ?>
</div>
<button class="carousel-control-prev" type="button" data-bs-target="#siteBanner" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span><span class="visually-hidden">Anterior</span></button>
<button class="carousel-control-next" type="button" data-bs-target="#siteBanner" data-bs-slide="next"><span class="carousel-control-next-icon"></span><span class="visually-hidden">Próximo</span></button>
</div>
</div>
<?php endif; ?>
</div>
<div class="hero-stats">
<div class="hero-stat"><strong>4</strong><small>soluções em destaque</small></div>
<div class="hero-stat"><strong>100%</strong><small>condições transparentes</small></div>
<div class="hero-stat"><strong>LGPD</strong><small>privacidade protegida</small></div>
<div class="hero-stat"><strong>Online</strong><small>simulação sem compromisso</small></div>
</div>
</div>
</section>

<?php if (!empty($cfg['site_secao_sobre'])): ?>
<section class="site-section alt">
<div class="container">
<div class="row align-items-center g-4 g-lg-5">
<div class="col-lg-6">
<div class="section-heading"><span class="section-kicker">Quem somos</span><h2 class="section-title">Crédito com responsabilidade</h2><p class="section-subtitle"><?= e($cfg['site_texto_sobre'] ?? '') ?></p></div>
<div class="d-flex flex-wrap gap-2"><span class="badge badge-info-site rounded-pill px-3 py-2">Atendimento humano</span><span class="badge badge-info-site rounded-pill px-3 py-2">Análise criteriosa</span><span class="badge badge-info-site rounded-pill px-3 py-2">Dados protegidos</span></div>
</div>
<div class="col-lg-6">
<div class="row g-3">
<div class="col-sm-6"><div class="feature-card card h-100"><div class="card-body"><div class="feature-icon"><i class="bi bi-eye"></i></div><h3 class="h6">Transparência</h3><p class="text-muted small mb-0">Você entende cada parcela antes de contratar.</p></div></div></div>
<div class="col-sm-6"><div class="feature-card card h-100"><div class="card-body"><div class="feature-icon"><i class="bi bi-speedometer2"></i></div><h3 class="h6">Agilidade</h3><p class="text-muted small mb-0">Processo simples do pedido à liberação.</p></div></div></div>
<div class="col-sm-6"><div class="feature-card card h-100"><div class="card-body"><div class="feature-icon"><i class="bi bi-file-earmark-check"></i></div><h3 class="h6">Clareza</h3><p class="text-muted small mb-0">Contrato com condições objetivas e legíveis.</p></div></div></div>
<div class="col-sm-6"><div class="feature-card card h-100"><div class="card-body"><div class="feature-icon"><i class="bi bi-lock"></i></div><h3 class="h6">Privacidade</h3><p class="text-muted small mb-0">Seus dados usados apenas para análise de crédito.</p></div></div></div>
</div>
</div>
</div>
</div>
</section>
<?php endif; ?>

<section id="servicos" class="site-section">
<div class="container">
<div class="section-heading"><span class="section-kicker">Soluções</span><h2 class="section-title">Produtos para o seu momento</h2><p class="section-subtitle">Compare as opções disponíveis e simule com tranquilidade. Condições finais dependem de análise de crédito.</p></div>
<?php if (!empty($cfg['site_secao_produtos'])): ?>
<?php if ($produtos !== []): ?>
<div class="row g-4">
<?php foreach ($produtos as $i => $p): ?>
<div class="col-md-6 col-xl-4">
<div class="product-card card h-100">
<div class="card-body">
<div class="d-flex justify-content-between align-items-start gap-2">
<div class="product-icon"><i class="bi <?= e($iconesProduto[$i % count($iconesProduto)]) ?>"></i></div>
<?php if (!empty($p['_simulavel'])): ?><span class="badge badge-info-site">Disponível para simulação</span><?php else: ?><span class="badge badge-review-site">Informativo</span><?php endif; ?>
</div>
<h3 class="h5 mt-3"><?= e($p['nome']) ?></h3>
<p class="text-muted"><?= e($p['descricao_site'] ?? '') ?></p>
<div class="product-meta">
<div><i class="bi bi-cash"></i><span><?= e(money($p['valor_min'])) ?> a <?= e(money($p['valor_max'])) ?></span></div>
<div><i class="bi bi-calendar3"></i><span><?= (int) $p['prazo_min'] ?> a <?= (int) $p['prazo_max'] ?> parcelas</span></div>
<div><i class="bi bi-calculator"></i><span><?= e($p['metodo']) ?></span></div>
</div>
<?php if (!empty($p['requisitos_site'])): ?><p class="small text-muted mb-3"><strong>Requisitos:</strong> <?= e($p['requisitos_site']) ?></p><?php endif; ?>
<?php if (!empty($p['_simulavel'])): ?><a href="<?= e(base_url('/site#contratacao')) ?>" class="btn btn-outline-primary w-100">Contratar este produto</a><?php else: ?><a href="<?= e(base_url('/site#contato')) ?>" class="btn btn-outline-secondary w-100">Solicitar informações</a><?php endif; ?>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="alert alert-info">Produtos serão publicados aqui em breve.</div>
<?php endif; ?>
<?php else: ?>
<div class="alert alert-secondary">Produtos e serviços indisponíveis no momento.</div>
<?php endif; ?>

<div id="simulador" class="site-panel card mt-5">
<div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><h2 class="h4 mb-0"><i class="bi bi-calculator me-2"></i>Simulador de crédito</h2><span class="text-muted small">Sem compromisso e sem envio de dados</span></div>
<div class="card-body">
<?php if (!empty($cfg['site_secao_simulador'])): ?>
<?php if ($produtosSimulaveis === []): ?>
<div class="alert alert-warning mb-0">A simulação estará disponível após a validação jurídica das condições dos produtos.</div>
<?php else: ?>
<form method="post" action="<?= e(base_url('/site/simular')) ?>" class="row g-3 align-items-end"><?= csrf_field() ?>
<div class="col-md-3"><label class="form-label" for="produto_id">Produto</label><select id="produto_id" name="produto_id" class="form-select" required><?php foreach ($produtosSimulaveis as $p): ?><option value="<?= e($p['id']) ?>"><?= e($p['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label" for="valor">Valor desejado (R$)</label><input id="valor" type="number" step="0.01" min="1" name="valor" class="form-control" placeholder="5.000,00" required></div>
<div class="col-md-2"><label class="form-label" for="parcelas">Parcelas</label><input id="parcelas" type="number" min="1" max="360" name="parcelas" class="form-control" value="12" required></div>
<div class="col-md-2"><label class="form-label" for="juros_adicionais">Juros adicionais (%)</label><input id="juros_adicionais" type="number" min="0" max="100" step="0.01" name="juros_adicionais" class="form-control" title="Soma à taxa mensal do produto nesta simulação" value="<?= e(number_format((float) ($simulacao['entrada']['juros_adicionais'] ?? 0), 2, '.', '')) ?>"></div>
<div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-arrow-right-circle me-1"></i>Simular</button></div>
</form>
<?php if ($simulacao): ?>
<div class="simulator-result mt-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3"><div><span class="text-muted d-block small">Taxa considerada</span><strong><?= e(number_format((float) ($simulacao['entrada']['taxa_mensal'] ?? 0), 2, ',', '.')) ?>% a.m.</strong></div><div><span class="text-muted d-block small">Parcela estimada</span><strong><?= e(money($simulacao['parcela'])) ?></strong><span class="text-muted"> em <?= (int) $simulacao['entrada']['parcelas'] ?>x</span></div><div><span class="text-muted d-block small">Total estimado</span><strong><?= e(money($simulacao['total'])) ?></strong></div><div class="text-md-end"><span class="text-muted d-block small">Juros estimados</span><strong><?= e(money($simulacao['juros_total'])) ?></strong></div></div>
<p class="small text-muted mt-3 mb-0">Valores simulados não constituem proposta de crédito e podem variar após análise.</p>
</div>
<div class="table-responsive mt-3"><table class="table table-sm table-hover"><thead><tr><th>#</th><th>Vencimento</th><th>Principal</th><th>Juros</th><th>Parcela</th></tr></thead><tbody><?php foreach ($simulacao['tabela'] as $p): ?><tr><td><?= e($p['numero']) ?></td><td><?= e(data_br($p['vencimento'])) ?></td><td><?= e(money($p['principal'])) ?></td><td><?= e(money($p['juros'])) ?></td><td><?= e(money($p['valor'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<?php endif; ?>
<?php else: ?><p class="text-muted mb-0">Simulador indisponível no momento.</p><?php endif; ?>
</div>
</div>
</div>
</section>

<?php if (!empty($cfg['site_secao_contratacao'])): ?>
<section id="contratacao" class="site-section alt">
<div class="container">
<div class="section-heading"><span class="section-kicker">Contratação online</span><h2 class="section-title">Solicite seu empréstimo em poucos minutos</h2><p class="section-subtitle">Envie sua solicitação com os dados básicos. Nossa equipe analisa e retorna pelo e-mail informado.</p></div>
<div class="row g-4 align-items-start">
<div class="col-lg-4">
<div class="feature-card card h-100"><div class="card-body">
<div class="feature-icon"><i class="bi bi-file-earmark-check"></i></div>
<h3 class="h5">Como funciona</h3>
<ol class="text-muted small mb-4"><li>Escolha o produto e informe o valor desejado.</li><li>Preencha seus dados e a finalidade do crédito.</li><li>Acompanhe o retorno da análise pelo e-mail.</li></ol>
<div class="legal-note"><p class="small mb-0">O envio desta solicitação não garante aprovação. A contratação depende de análise de crédito, validação documental e assinatura do contrato.</p></div>
</div></div>
</div>
<div class="col-lg-8">
<div class="site-panel card">
<div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><h3 class="h5 mb-0"><i class="bi bi-pencil-square me-2"></i>Formulário de solicitação</h3><span class="text-muted small"><i class="bi bi-shield-lock me-1"></i>Dados protegidos pela LGPD</span></div>
<div class="card-body">
<?php if ($produtosSimulaveis === []): ?>
<div class="alert alert-warning mb-0">A contratação online estará disponível após a validação jurídica das condições dos produtos.</div>
<?php else: ?>
<form method="post" action="<?= e(base_url('/site/contratar')) ?>" class="row g-3"><?= csrf_field() ?>
<div class="col-md-6"><label class="form-label" for="contratar_produto">Produto</label><select id="contratar_produto" name="produto_id" class="form-select" required><?php foreach ($produtosSimulaveis as $p): ?><option value="<?= e($p['id']) ?>"><?= e($p['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="contratar_tipo">Tipo de cliente</label><select id="contratar_tipo" name="tipo_cliente" class="form-select" required><option value="PF">Pessoa física</option><option value="PJ">Pessoa jurídica</option></select></div>
<div class="col-md-6"><label class="form-label" for="contratar_nome">Nome completo / razão social</label><input id="contratar_nome" name="nome" class="form-control" minlength="3" maxlength="180" required></div>
<div class="col-md-6"><label class="form-label" for="contratar_documento">CPF / CNPJ</label><input id="contratar_documento" name="cpf_cnpj" class="form-control" maxlength="20" required><div class="form-text">11 dígitos para CPF ou 14 para CNPJ; o tipo é ajustado automaticamente.</div></div>
<div class="col-md-6"><label class="form-label" for="contratar_email">E-mail</label><input id="contratar_email" name="email" type="email" class="form-control" maxlength="150" required></div>
<div class="col-md-6"><label class="form-label" for="contratar_telefone">Telefone</label><input id="contratar_telefone" name="telefone" class="form-control" maxlength="30"></div>
<div class="col-md-4"><label class="form-label" for="contratar_valor">Valor desejado (R$)</label><input id="contratar_valor" name="valor_solicitado" type="number" step="0.01" min="1" class="form-control" required></div>
<div class="col-md-4"><label class="form-label" for="contratar_parcelas">Parcelas desejadas</label><input id="contratar_parcelas" name="parcelas" type="number" min="1" max="360" class="form-control" value="12" required></div>
<div class="col-md-4"><label class="form-label" for="contratar_renda">Renda / faturamento (R$)</label><input id="contratar_renda" name="renda_faturamento" type="number" step="0.01" min="0" class="form-control" required></div>
<div class="col-12"><label class="form-label" for="contratar_finalidade">Finalidade do crédito</label><input id="contratar_finalidade" name="finalidade" class="form-control" minlength="5" maxlength="255" placeholder="Ex.: capital de giro, reforma, consolidação de dívidas" required></div>
<div class="col-12"><label class="form-label" for="contratar_mensagem">Mensagem (opcional)</label><textarea id="contratar_mensagem" name="mensagem" class="form-control" rows="3" maxlength="1000" placeholder="Conte-nos mais sobre sua solicitação"></textarea></div>
<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="aceite_lgpd" value="1" id="contratar_lgpd" required><label class="form-check-label small" for="contratar_lgpd">Autorizo o tratamento dos meus dados pessoais exclusivamente para análise de crédito, nos termos da LGPD.</label></div></div>
<div class="col-12"><div class="d-none"><label for="contratar_website">Deixe este campo em branco</label><input id="contratar_website" name="website" type="text" tabindex="-1" autocomplete="off"></div><button class="btn btn-cta"><i class="bi bi-send-check me-1"></i>Enviar solicitação</button></div>
</form>
<?php endif; ?>
</div>
</div>
</div>
</div>
</div>
</section>
<?php endif; ?>

<?php if (!empty($cfg['site_secao_vantagens'])): ?>
<section id="vantagens" class="site-section alt">
<div class="container">
<div class="section-heading"><span class="section-kicker">Vantagens</span><h2 class="section-title">Por que escolher a gente</h2><p class="section-subtitle">Mais clareza, menos surpresas e um atendimento que acompanha você.</p></div>
<div class="row g-4">
<?php foreach ($vantagens as $i => $vantagem): ?>
<div class="col-md-6 col-lg-4"><div class="feature-card card h-100"><div class="card-body"><div class="feature-icon"><i class="bi <?= e($iconesVantagem[$i % count($iconesVantagem)]) ?>"></i></div><h3 class="h6"><?= e($vantagem) ?></h3></div></div></div>
<?php endforeach; ?>
</div>
</div>
</section>
<?php endif; ?>

<?php if (!empty($cfg['site_secao_como_funciona'])): ?>
<section id="como-funciona" class="site-section">
<div class="container">
<div class="section-heading"><span class="section-kicker">Como funciona</span><h2 class="section-title">Cinco passos até a liberação</h2><p class="section-subtitle">Um caminho simples, com cada etapa explicada antes de você seguir em frente.</p></div>
<div class="steps-grid">
<?php foreach ($etapas as $i => $etapa): ?>
<div class="step-card card"><div class="step-number"><?= (int) $i + 1 ?></div><p><strong><?= e($etapa) ?></strong></p></div>
<?php endforeach; ?>
</div>
</div>
</section>
<?php endif; ?>

<section class="site-section alt">
<div class="container">
<div class="row g-4 g-lg-5">
<div class="col-lg-7">
<?php if (!empty($cfg['site_secao_noticias'])): ?>
<div class="section-heading"><span class="section-kicker">Novidades</span><h2 class="section-title">Notícias e orientações</h2></div>
<div class="row g-3">
<?php foreach ($noticias as $n): ?>
<div class="col-md-6"><article class="news-card card h-100"><span class="news-date"><?= e(data_br($n['publicada_em'] ?? $n['created_at'])) ?></span><h3 class="mt-2"><a href="<?= e(base_url('/site/noticia/' . $n['slug'])) ?>"><?= e($n['titulo']) ?></a></h3><p class="text-muted small mb-0"><?= e($n['resumo'] ?? '') ?></p></article></div>
<?php endforeach; ?>
<?php if ($noticias === []): ?><div class="col-12"><p class="text-muted">Nenhuma notícia publicada no momento.</p></div><?php endif; ?>
</div>
<?php endif; ?>
<?php if (!empty($cfg['site_secao_faq'])): ?>
<div id="faq" class="mt-5"><div class="section-heading"><span class="section-kicker">Dúvidas</span><h2 class="section-title">Perguntas frequentes</h2></div>
<div class="accordion" id="faqSite"><?php foreach ($faq as $i => $f): ?><div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= e($i) ?>" aria-expanded="false" aria-controls="faq<?= e($i) ?>"><?= e($f['pergunta']) ?></button></h2><div id="faq<?= e($i) ?>" class="accordion-collapse collapse" data-bs-parent="#faqSite"><div class="accordion-body"><?= e($f['resposta']) ?></div></div></div><?php endforeach; ?></div>
<?php if ($faq === []): ?><p class="text-muted">Nenhuma pergunta cadastrada.</p><?php endif; ?>
</div>
<?php endif; ?>
</div>
<div class="col-lg-4 g-lg-5">
<?php if (!empty($cfg['site_secao_depoimentos'])): ?>
<div id="depoimentos" class="mb-4"><div class="section-heading"><span class="section-kicker">Depoimentos</span><h2 class="section-title">Quem já confiou</h2></div>
<?php foreach ($depoimentos as $d): ?><blockquote class="testimonial-card card mb-3"><p class="mb-2">“<?= e($d['texto']) ?>”</p><footer class="blockquote-footer mb-0"><?= e($d['nome']) ?><?php if (!empty($d['empresa'])): ?> · <?= e($d['empresa']) ?><?php endif; ?></footer></blockquote><?php endforeach; ?>
<?php if ($depoimentos === []): ?><p class="text-muted">Nenhum depoimento autorizado.</p><?php endif; ?>
</div>
<?php endif; ?>
<div id="contato" class="contact-card card">
<div class="card-header"><i class="bi bi-chat-left-text me-2"></i>Fale com a equipe</div>
<div class="card-body">
<?php if (!empty($cfg['site_secao_contato'])): ?>
<form method="post" action="<?= e(base_url('/site/contato')) ?>" class="row g-2"><?= csrf_field() ?>
<div class="col-12"><label class="form-label visually-hidden" for="contato_nome">Nome</label><input id="contato_nome" name="nome" class="form-control" placeholder="Nome *" required></div>
<div class="col-md-6"><label class="form-label visually-hidden" for="contato_email">E-mail</label><input id="contato_email" name="email" type="email" class="form-control" placeholder="E-mail *" required></div>
<div class="col-md-6"><label class="form-label visually-hidden" for="contato_telefone">Telefone</label><input id="contato_telefone" name="telefone" class="form-control" placeholder="Telefone"></div>
<div class="col-12"><label class="form-label visually-hidden" for="contato_assunto">Assunto</label><input id="contato_assunto" name="assunto" class="form-control" placeholder="Assunto"></div>
<div class="col-12"><label class="form-label visually-hidden" for="contato_mensagem">Mensagem</label><textarea id="contato_mensagem" name="mensagem" class="form-control" rows="3" placeholder="Mensagem *" required minlength="10"></textarea></div>
<div class="col-12"><button class="btn btn-cta"><i class="bi bi-send me-1"></i>Enviar mensagem</button></div>
</form>
<?php else: ?><p class="mb-0">Canal de contato indisponível no momento.</p><?php endif; ?>
</div>
</div>
</div>
</div>
</div>
</section>

<section class="site-section">
<div class="container">
<div class="legal-note">
<p><strong>Aviso legal:</strong> <?= e($cfg['aviso_legal'] ?? '') ?></p>
<p><strong>Privacidade:</strong> <?= e($cfg['politica_privacidade'] ?? '') ?></p>
<p class="mb-0"><strong>Termos de uso:</strong> <?= e($cfg['termos_uso'] ?? '') ?></p>
</div>
</div>
</section>
