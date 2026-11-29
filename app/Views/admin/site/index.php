<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Administração do site</h2><div class="page-subtitle">Conteúdo público editado no painel; nada é fixo no código.</div></div><a href="<?= e(base_url('/site')) ?>" target="_blank" class="btn btn-outline-primary">Ver site público</a></div>
<div class="row g-3">
<?php foreach ($cards as $c): ?>
<div class="col-md-4"><div class="card card-erp h-100"><div class="card-body"><h3 class="h5"><?= e($c['label']) ?></h3><p class="display-6"><?= (int) $c['total'] ?></p>
<?php if (can('site', 'ver')): ?><a class="btn btn-sm btn-primary" href="<?= e(base_url('/gerenciar/' . $c['tabela'])) ?>">Gerenciar</a><?php endif; ?>
</div></div></div>
<?php endforeach; ?>
</div>
