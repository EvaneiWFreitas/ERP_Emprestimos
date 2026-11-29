<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($pagamento['cliente_nome']) ?> · <?= e($pagamento['emprestimo_numero']) ?></div></div><a href="<?= e(base_url('/pagamentos')) ?>" class="btn btn-outline-secondary">Voltar</a></div>
<div class="row g-3"><div class="col-lg-6"><div class="card card-erp"><div class="card-header">Comprovante interno</div><div class="card-body">
<p><strong>Status:</strong> <span class="badge bg-<?= $pagamento['status'] === 'CONFIRMADO' ? 'success' : 'danger' ?>"><?= e($pagamento['status']) ?></span></p>
<p><strong>Valor:</strong> <?= e(money($pagamento['valor'])) ?></p>
<p><strong>Data:</strong> <?= e(data_br($pagamento['data_pagamento'])) ?></p>
<p><strong>Meio:</strong> <?= e($pagamento['meio_pagamento']) ?> · <strong>Tipo:</strong> <?= e($pagamento['tipo']) ?></p>
<p><strong>Juros/multa/desconto:</strong> <?= e(money($pagamento['juros_mora'])) ?> / <?= e(money($pagamento['multa'])) ?> / <?= e(money($pagamento['desconto'])) ?></p>
<p><strong>Observações:</strong> <?= e($pagamento['observacoes'] ?: '-') ?></p>
</div></div></div>
<div class="col-lg-6"><div class="card card-erp"><div class="card-header">Conciliação financeira</div><div class="card-body">
<?php if ($movimentacao): ?><p><strong>Movimentação:</strong> <?= e($movimentacao['tipo']) ?> · <?= e(money($movimentacao['valor'])) ?> · <?= e(data_br($movimentacao['data'])) ?></p><?php else: ?><p class="text-muted">Sem movimentação vinculada.</p><?php endif; ?>
<?php if ($pagamento['status'] === 'CONFIRMADO' && can('pagamentos', 'cancelar')): ?>
<form method="post" action="<?= e(base_url('/pagamentos/' . $pagamento['id'] . '/estornar')) ?>"><?= csrf_field() ?>
<label class="form-label">Motivo do estorno *</label><textarea name="motivo" class="form-control mb-2" rows="2" required minlength="5"></textarea>
<button class="btn btn-outline-danger" data-confirm="Estornar pagamento e reverter movimentações?">Estornar</button></form>
<?php endif; ?>
</div></div></div></div>
<div class="card card-erp mt-3"><div class="card-header">Estornos</div><div class="card-body"><table class="table table-sm"><thead><tr><th>Data</th><th>Valor</th><th>Motivo</th></tr></thead><tbody>
<?php foreach ($estornos as $e): ?><tr><td><?= e(data_br($e['created_at'])) ?></td><td><?= e(money($e['valor'])) ?></td><td><?= e($e['motivo']) ?></td></tr><?php endforeach; ?>
<?php if ($estornos === []): ?><tr><td colspan="3" class="text-muted">Nenhum estorno.</td></tr><?php endif; ?></tbody></table></div></div>
