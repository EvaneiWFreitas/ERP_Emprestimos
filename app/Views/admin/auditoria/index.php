<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Auditoria e LGPD</h2><div class="page-subtitle">Registros imutáveis de ações administrativas e acessos a dados sensíveis.</div></div></div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 mb-3"><div class="col-md-3"><select name="modulo" class="form-select"><option value="">Todos os módulos</option><?php foreach ($modulos as $m): ?><option value="<?= e($m['modulo']) ?>" <?= $modulo === $m['modulo'] ? 'selected' : '' ?>><?= e($m['modulo']) ?></option><?php endforeach; ?></select></div><div class="col-md-3"><select name="acao" class="form-select"><option value="">Todas as ações</option><?php foreach ($acoes as $a): ?><option value="<?= e($a['acao']) ?>" <?= $acao === $a['acao'] ? 'selected' : '' ?>><?= e($a['acao']) ?></option><?php endforeach; ?></select></div><div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div></form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100"><thead><tr><th>Data</th><th>Usuário</th><th>Ação</th><th>Módulo</th><th>Entidade</th><th>IP</th><th>Detalhes</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td><?= e(data_br($l['created_at'])) ?></td><td><?= e($l['usuario_nome'] ?? 'Sistema') ?></td><td><?= e($l['acao']) ?></td><td><?= e($l['modulo']) ?></td><td><?= e(($l['entidade'] ?? '-') . '#' . ($l['entidade_id'] ?? '')) ?></td><td><?= e($l['ip']) ?></td><td><code><?= e($l['detalhes'] ?? '') ?></code></td></tr><?php endforeach; ?>
<?php if ($logs === []): ?><tr><td colspan="7" class="text-muted text-center py-3">Nenhum registro.</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Acessos a dados sensíveis</div><div class="card-body table-responsive">
<table class="table table-sm table-erp"><thead><tr><th>Data</th><th>Usuário</th><th>Cliente</th><th>Ação</th><th>Finalidade</th><th>IP</th></tr></thead><tbody>
<?php foreach ($sensiveis as $s): ?><tr><td><?= e(data_br($s['created_at'])) ?></td><td><?= e($s['usuario_nome'] ?? 'Sistema') ?></td><td><?= e($s['cliente_nome'] ?? '-') ?></td><td><?= e($s['acao']) ?></td><td><?= e($s['finalidade'] ?? '-') ?></td><td><?= e($s['ip']) ?></td></tr><?php endforeach; ?>
<?php if ($sensiveis === []): ?><tr><td colspan="6" class="text-muted">Nenhum acesso sensível registrado.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
