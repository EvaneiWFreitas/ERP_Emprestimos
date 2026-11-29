<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Aditivos contratuais</h2><div class="page-subtitle">Histórico de alterações e prorrogações registradas nos contratos.</div></div>
<?php if (can('contratos', 'editar')): ?><a href="<?= e(base_url('/aditivos/novo' . ($contratoId > 0 ? '?contrato_id=' . $contratoId : ''))) ?>" class="btn btn-primary">Novo aditivo</a><?php endif; ?></div>
<div class="card card-erp"><div class="card-header">Filtro</div><div class="card-body">
<form method="get" action="<?= e(base_url('/aditivos')) ?>" class="row g-2 align-items-end">
<div class="col-md-4"><label class="form-label">ID do contrato</label><input type="number" min="1" name="contrato_id" class="form-control" value="<?= $contratoId > 0 ? (int) $contratoId : '' ?>"></div>
<div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div>
</form>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Aditivos</div><div class="card-body table-responsive">
<table class="table table-hover table-erp datatable w-100"><thead><tr><th>Contrato</th><th>Cliente</th><th>Descrição</th><th>Validade</th><th>Registrado em</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $a): ?>
<tr>
<td><a href="<?= e(base_url('/contratos/' . $a['contrato_id'])) ?>"><?= e($a['contrato_numero']) ?></a></td>
<td><?= e($a['cliente_nome']) ?></td>
<td><?= e($a['descricao']) ?><?php if (!empty($a['conteudo'])): ?><div class="small text-muted"><?= e(mb_strimwidth((string) $a['conteudo'], 0, 120, '...')) ?></div><?php endif; ?></td>
<td><?= e(data_br($a['validade'] ?? null)) ?></td>
<td><?= e(data_br($a['created_at'])) ?></td>
<td><a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/contratos/' . $a['contrato_id'])) ?>">Ver contrato</a></td>
</tr>
<?php endforeach; ?>
<?php if ($rows === []): ?><tr><td colspan="6" class="text-muted text-center py-3">Nenhum aditivo encontrado.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
