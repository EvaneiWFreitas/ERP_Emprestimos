<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Licenciamento</h2><div class="page-subtitle">Assinatura digital e prazo de validade da instalação.</div></div></div>
<div class="row g-3">
<div class="col-lg-7"><div class="card card-erp"><div class="card-header">Licença atual</div><div class="card-body">
<p><strong>Chave:</strong> <?= e($licenca['chave'] ?? '-') ?></p>
<p><strong>Proprietário:</strong> <?= e($licenca['proprietario'] ?? '-') ?> · <strong>Empresa:</strong> <?= e($licenca['empresa_licenciada'] ?? '-') ?></p>
<p><strong>Installation ID:</strong> <?= e($licenca['installation_id'] ?? '-') ?></p>
<p><strong>Status:</strong> <span class="badge bg-<?= ($licenca['status'] ?? '') === 'ATIVA' ? 'success' : 'danger' ?>"><?= e($licenca['status'] ?? '-') ?></span></p>
<p><strong>Ativação:</strong> <?= e(data_br($licenca['data_ativacao'] ?? '')) ?> · <strong>Vencimento:</strong> <?= e(data_br($licenca['data_vencimento'] ?? '')) ?></p>
<p><strong>Dias contratados:</strong> <?= (int) ($licenca['dias_contratados'] ?? 0) ?> · <strong>Assinatura:</strong> <?= strlen((string) ($licenca['assinatura'] ?? '')) ?> caracteres</p>
<div class="alert <?= ($validacao['valida'] ?? false) ? 'alert-success' : 'alert-danger' ?>">Validação: <?= e($validacao['motivo'] ?? json_encode($validacao, JSON_UNESCAPED_UNICODE)) ?></div>
<?php if (can('licenciamento', 'editar')): ?>
<form method="post" action="<?= e(base_url('/licenciamento/acao')) ?>" class="row g-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($licenca['id'] ?? 0) ?>">
<div class="col-md-4"><select name="acao" class="form-select"><option value="prorrogar">Prorrogar</option><option value="renovar">Renovar</option><option value="suspender">Suspender</option><option value="reativar">Reativar</option></select></div>
<div class="col-md-3"><input type="number" name="dias" min="1" max="3650" class="form-control" placeholder="Dias" value="30"></div>
<div class="col-auto"><button class="btn btn-primary">Aplicar</button></div>
</form>
<?php endif; ?>
</div></div></div>
<div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Histórico</div><div class="card-body table-responsive">
<table class="table table-sm"><thead><tr><th>Data</th><th>Ação</th><th>Usuário</th><th>Detalhes</th></tr></thead><tbody>
<?php foreach ($historico as $h): ?><tr><td><?= e(data_br($h['created_at'])) ?></td><td><?= e($h['acao']) ?></td><td><?= e($h['usuario_nome'] ?? '-') ?></td><td><?= e($h['detalhes'] ?? '-') ?></td></tr><?php endforeach; ?>
<?php if ($historico === []): ?><tr><td colspan="4" class="text-muted">Nenhuma alteração registrada.</td></tr><?php endif; ?>
</tbody></table>
</div></div></div>
</div>
