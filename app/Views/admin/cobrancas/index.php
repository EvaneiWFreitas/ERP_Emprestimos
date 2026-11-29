<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Cobrança</h2><div class="page-subtitle">Parcelas vencidas e histórico de contatos registrados.</div></div></div>
<div class="card card-erp"><div class="card-header">Parcelas em atraso</div><div class="card-body table-responsive">
<table class="table table-hover table-erp datatable w-100"><thead><tr><th>Contrato</th><th>Cliente</th><th>Parcela</th><th>Vencimento</th><th>Dias</th><th>Saldo</th><th></th></tr></thead><tbody>
<?php foreach ($overdue as $p): ?>
<tr><td><?= e($p['emprestimo_numero']) ?></td><td><?= e($p['cliente_nome']) ?><div class="small text-muted"><?= e(DocumentValidator::formatar($p['cpf_cnpj'] ?? '')) ?></div></td><td>#<?= (int) $p['numero'] ?></td><td><?= e(data_br($p['vencimento'])) ?></td><td><?= (int) $p['dias_atraso'] ?></td><td><?= e(money(max(0, (float) $p['valor_parcela'] - (float) $p['valor_pago']))) ?></td>
<td><?php if (can('cobrancas', 'criar')): ?><a class="btn btn-sm btn-primary" href="<?= e(base_url('/cobrancas/novo?parcela_id=' . $p['id'])) ?>">Cobrar</a><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if ($overdue === []): ?><tr><td colspan="7" class="text-muted text-center py-3">Nenhuma parcela em atraso.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Histórico de cobranças</div><div class="card-body table-responsive">
<table class="table table-sm table-erp"><thead><tr><th>Data</th><th>Cliente</th><th>Parcela</th><th>Meio</th><th>Status</th><th>Promessa</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($historico as $c): ?><tr>
<td><?= e(data_br($c['created_at'])) ?></td><td><?= e($c['cliente_nome']) ?></td><td><?= $c['parcela_id'] ? '#' . (int) $c['parcela_numero'] : '-' ?></td><td><?= e($c['meio']) ?></td><td><?= e($c['status']) ?></td><td><?= e(data_br($c['promessa_data'])) ?></td>
<td class="text-nowrap">
<?php if (can('cobrancas', 'editar') && !in_array($c['status'], ['CONCLUIDA'], true)): ?>
<form method="post" class="d-inline" action="<?= e(base_url('/cobrancas/' . $c['id'] . '/promessa')) ?>"><?= csrf_field() ?><input type="date" name="promessa_data" class="form-control form-control-sm d-inline w-auto" required><button class="btn btn-sm btn-outline-primary">Promessa</button></form>
<form method="post" class="d-inline" action="<?= e(base_url('/cobrancas/' . $c['id'] . '/concluir')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-success">Concluir</button></form>
<?php endif; ?>
</td></tr><?php endforeach; ?>
<?php if ($historico === []): ?><tr><td colspan="7" class="text-muted">Nenhuma cobrança registrada.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
