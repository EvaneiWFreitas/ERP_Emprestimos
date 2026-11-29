<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Renegociações</h2><div class="page-subtitle">Solicitações de renegociação, aprovação jurídica e geração do novo plano de parcelas.</div></div>
<?php if (can('renegociacoes', 'criar')): ?><a href="<?= e(base_url('/renegociacoes/novo')) ?>" class="btn btn-primary">Nova renegociação</a><?php endif; ?></div>
<div class="card card-erp"><div class="card-header">Filtros</div><div class="card-body">
<form method="get" action="<?= e(base_url('/renegociacoes')) ?>" class="row g-2 align-items-end">
<div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">Todos</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
<div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div>
</form>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Solicitações</div><div class="card-body table-responsive">
<table class="table table-hover table-erp datatable w-100"><thead><tr><th>Número</th><th>Empréstimo</th><th>Cliente</th><th>Valor original</th><th>Valor novo</th><th>Parcelas</th><th>Vencimento</th><th>Status</th><th>Registrado por</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><a href="<?= e(base_url('/renegociacoes/' . $r['id'])) ?>"><?= e($r['numero']) ?></a></td>
<td><a href="<?= e(base_url('/emprestimos/' . $r['emprestimo_id'])) ?>"><?= e($r['emprestimo_numero']) ?></a></td>
<td><?= e($r['cliente_nome']) ?></td>
<td><?= e(money($r['valor_original'])) ?></td>
<td><?= e(money($r['valor_novo'])) ?></td>
<td><?= (int) $r['parcelas'] ?></td>
<td><?= e(data_br($r['novo_vencimento'])) ?></td>
<td><span class="badge bg-<?= $r['status'] === 'APROVADA' ? 'success' : ($r['status'] === 'CANCELADA' ? 'danger' : ($r['status'] === 'QUITADA' ? 'secondary' : 'warning')) ?>"><?= e($r['status']) ?></span></td>
<td><?= e($r['usuario_nome'] ?? '-') ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/renegociacoes/' . $r['id'])) ?>">Ver</a><?php if ((int) ($r['aditivos'] ?? 0) > 0): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/aditivos?contrato_id=' . (int) $r['contrato_id'])) ?>">Aditivos</a><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if ($rows === []): ?><tr><td colspan="10" class="text-muted text-center py-3">Nenhuma renegociação encontrada.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
