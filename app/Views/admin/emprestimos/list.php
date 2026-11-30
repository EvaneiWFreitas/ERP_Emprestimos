<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Empréstimos</h2><div class="page-subtitle">Operações geradas a partir de solicitações aprovadas.</div></div>
</div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="form-select"><option value="">Todos</option><?php foreach (['ANALISE', 'APROVADO', 'LIBERADO', 'QUITADO', 'CANCELADO', 'RENEGOCIADO'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div><div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div></form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
<thead><tr><th>Número</th><th>Cliente</th><th>Produto</th><th>Valor aprovado</th><th>Parcela</th><th>Juros</th><th>Parcelas pagas</th><th>Liberação</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr>
<td><a href="<?= e(base_url('/emprestimos/' . $row['id'])) ?>"><?= e($row['numero']) ?></a></td>
<td><?= e($row['cliente_nome']) ?><div class="small text-muted"><?= e($row['cliente_codigo']) ?></div></td>
<td><?= e($row['produto_nome'] ?? '-') ?></td>
<td><?= e(money($row['valor_aprovado'])) ?></td>
<td><?= e(money($row['valor_parcela'])) ?></td>
<td><?= e(money($row['valor_juros'] ?? 0)) ?></td>
<td><?= (int) $row['pagas'] ?>/<?= (int) $row['total_parcelas'] ?></td>
<td><?= e(data_br($row['data_liberacao'])) ?></td>
<td><span class="badge bg-<?= in_array($row['status'], ['LIBERADO', 'QUITADO'], true) ? 'success' : ($row['status'] === 'CANCELADO' ? 'secondary' : 'warning') ?>"><?= e($row['status']) ?></span></td>
<td class="text-nowrap">
<?php if (can('emprestimos', 'ver')): ?><a href="<?= e(base_url('/emprestimos/' . $row['id'])) ?>" class="btn btn-sm btn-outline-info me-1" title="Ver todas as informações"><i class="bi bi-eye me-1"></i>Ver</a><?php endif; ?>
<?php if (can('emprestimos', 'editar')): ?><a href="<?= e(base_url('/emprestimos/' . $row['id'] . '/editar')) ?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil me-1"></i>Editar</a><?php endif; ?>
<?php if (can('emprestimos', 'excluir')): ?><a href="<?= e(base_url('/emprestimos/' . $row['id'] . '/confirmar-exclusao')) ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Excluir</a><?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>
