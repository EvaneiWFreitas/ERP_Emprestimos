<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Parcelas</h2><div class="page-subtitle">Acompanhamento das parcelas e vencimentos.</div></div></div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 mb-3"><div class="col-md-3"><select name="situacao" class="form-select"><option value="">Todas</option><?php foreach (['PENDENTE', 'A_VENCER', 'VENCIDA', 'PARCIAL', 'PAGA', 'RENEGOCIADA', 'CANCELADA'] as $s): ?><option value="<?= $s ?>" <?= $situacao === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div><div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div></form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100"><thead><tr><th>Empréstimo</th><th>Cliente</th><th>#</th><th>Vencimento</th><th>Valor</th><th>Pago</th><th>Situação</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr>
<td><a href="<?= e(base_url('/emprestimos/' . $p['emprestimo_id'])) ?>"><?= e($p['emprestimo_numero']) ?></a></td><td><?= e($p['cliente_nome']) ?></td><td><?= (int) $p['numero'] ?></td><td><?= e(data_br($p['vencimento'])) ?></td><td><?= e(money($p['valor_parcela'])) ?></td><td><?= e(money($p['valor_pago'])) ?></td>
<td><span class="badge bg-<?= $p['situacao'] === 'PAGA' ? 'success' : ($p['situacao'] === 'VENCIDA' ? 'danger' : 'warning') ?>"><?= e($p['situacao']) ?></span></td>
<td class="text-nowrap"><?php if (can('parcelas', 'editar') && !in_array($p['situacao'], ['PAGA', 'CANCELADA'], true)): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/parcelas/' . $p['id'] . '/editar')) ?>"><i class="bi bi-pencil"></i></a><?php endif; ?>
<?php if (can('parcelas', 'cancelar') && !in_array($p['situacao'], ['PAGA', 'CANCELADA'], true)): ?><form method="post" class="d-inline" action="<?= e(base_url('/parcelas/' . $p['id'] . '/cancelar')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Cancelar parcela?"><i class="bi bi-x-lg"></i></button></form><?php endif; ?></td>
</tr><?php endforeach; ?>
<?php if ($rows === []): ?><tr><td colspan="8" class="text-muted text-center py-3">Nenhuma parcela encontrada.</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
