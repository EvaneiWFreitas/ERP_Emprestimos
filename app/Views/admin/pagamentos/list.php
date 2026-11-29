<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Pagamentos</h2><div class="page-subtitle">Recebimentos conciliados com parcelas, juros e movimentação financeira.</div></div>
    <?php if (can('pagamentos', 'criar')): ?><a href="<?= e(base_url('/pagamentos/novo')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Registrar pagamento</a><?php endif; ?>
</div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="form-select"><option value="">Todos</option><option value="CONFIRMADO" <?= $status === 'CONFIRMADO' ? 'selected' : '' ?>>Confirmado</option><option value="ESTORNADO" <?= $status === 'ESTORNADO' ? 'selected' : '' ?>>Estornado</option></select></div><div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div></form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
<thead><tr><th>Número</th><th>Cliente</th><th>Empréstimo</th><th>Valor</th><th>Data</th><th>Meio</th><th>Tipo</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td><a href="<?= e(base_url('/pagamentos/' . $row['id'])) ?>"><?= e($row['numero']) ?></a></td><td><?= e($row['cliente_nome']) ?></td><td><?= e($row['emprestimo_numero']) ?></td><td><?= e(money($row['valor'])) ?></td><td><?= e(data_br($row['data_pagamento'])) ?></td><td><?= e($row['meio_pagamento']) ?></td><td><?= e($row['tipo']) ?></td><td><span class="badge bg-<?= $row['status'] === 'CONFIRMADO' ? 'success' : 'danger' ?>"><?= e($row['status']) ?></span></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>
