<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Backups</h2><div class="page-subtitle">Exportações completas do banco com `mysqldump`, armazenadas fora da web.</div></div><?php if (can('backup', 'criar')): ?><form method="post" action="<?= e(base_url('/backup/criar')) ?>"><?= csrf_field() ?><button class="btn btn-primary">Criar backup agora</button></form><?php endif; ?></div>
<div class="card card-erp"><div class="card-body"><div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
<thead><tr><th>Arquivo</th><th>Tamanho</th><th>Criado em</th><th></th></tr></thead><tbody>
<?php foreach ($arquivos as $a): ?><tr><td><code><?= e($a['nome']) ?></code></td><td><?= number_format($a['bytes'] / 1024 / 1024, 2, ',', '.') ?> MB</td><td><?= e(date('d/m/Y H:i:s', $a['data'])) ?></td><td class="text-end">
<?php if (can('backup', 'exportar')): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/backup/' . rawurlencode($a['nome']) . '/baixar')) ?>">Baixar</a><?php endif; ?>
<?php if (can('backup', 'criar')): ?><form method="post" action="<?= e(base_url('/backup/' . rawurlencode($a['nome']) . '/excluir')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Remover este backup?')">Excluir</button></form><?php endif; ?>
</td></tr><?php endforeach; ?>
<?php if ($arquivos === []): ?><tr><td colspan="4" class="text-muted text-center py-3">Nenhum backup criado.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
