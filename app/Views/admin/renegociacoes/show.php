<div class="d-flex justify-content-between align-items-center mb-3">
<div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($renegociacao['cliente_nome']) ?> · empréstimo <a href="<?= e(base_url('/emprestimos/' . $renegociacao['emprestimo_id'])) ?>"><?= e($renegociacao['emprestimo_numero']) ?></a></div></div>
<a href="<?= e(base_url('/renegociacoes')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-erp h-100"><div class="card-header">Solicitação</div><div class="card-body">
<p><strong>Status:</strong> <span class="badge bg-<?= $renegociacao['status'] === 'APROVADA' ? 'success' : ($renegociacao['status'] === 'CANCELADA' ? 'danger' : 'warning') ?>"><?= e($renegociacao['status']) ?></span></p>
<p><strong>Registrada em:</strong> <?= e(data_br($renegociacao['created_at'])) ?> por <?= e($renegociacao['usuario_nome'] ?? '-') ?></p>
<p><strong>Valor original:</strong> <?= e(money($renegociacao['valor_original'])) ?></p>
<p><strong>Novo valor:</strong> <?= e(money($renegociacao['valor_novo'])) ?></p>
<p><strong>Novo prazo:</strong> <?= (int) $renegociacao['parcelas'] ?> parcelas</p>
<p><strong>Taxa mensal:</strong> <?= e($renegociacao['taxa']) ?>%</p>
<p><strong>Primeiro vencimento:</strong> <?= e(data_br($renegociacao['novo_vencimento'])) ?></p>
<p><strong>Acordo:</strong> <?= nl2br(e($renegociacao['acordo'] ?? '-')) ?></p>
<?php if ($errosJuridicos !== []): ?><div class="alert alert-danger small">Validação jurídica: <?= e(implode(' ', $errosJuridicos)) ?></div><?php else: ?><div class="alert alert-success small">Validação jurídica do produto concluída.</div><?php endif; ?>
<?php if ($renegociacao['status'] === 'PENDENTE'): ?>
<?php if (can('renegociacoes', 'aprovar') && $errosJuridicos === []): ?>
<form method="post" action="<?= e(base_url('/renegociacoes/' . $renegociacao['id'] . '/aprovar')) ?>" class="mt-3"><?= csrf_field() ?>
<button class="btn btn-success w-100" data-confirm="Aprovar a renegociação e substituir as parcelas em aberto?">Aprovar renegociação</button></form>
<?php endif; ?>
<?php if (can('renegociacoes', 'editar')): ?>
<form method="post" action="<?= e(base_url('/renegociacoes/' . $renegociacao['id'] . '/reprovar')) ?>" class="mt-3"><?= csrf_field() ?>
<label class="form-label">Justificativa da reprovação</label>
<textarea name="justificativa" class="form-control form-control-sm mb-2" rows="2" required></textarea>
<button class="btn btn-outline-danger w-100">Reprovar</button></form>
<?php endif; ?>
<?php endif; ?>
</div></div></div>
<div class="col-lg-8">
<div class="card card-erp"><div class="card-header">Plano recalculado</div><div class="card-body">
<?php if ($plano !== null): ?>
<div class="row g-2 mb-3"><div class="col-md-3"><strong>Parcela:</strong> <?= e(money($plano['parcela'])) ?></div><div class="col-md-3"><strong>Total:</strong> <?= e(money($plano['total'])) ?></div><div class="col-md-3"><strong>Juros:</strong> <?= e(money($plano['juros_total'])) ?></div><div class="col-md-3"><strong>Base:</strong> <?= e(money($plano['base'])) ?></div></div>
<div class="table-responsive"><table class="table table-sm table-erp datatable"><thead><tr><th>#</th><th>Vencimento</th><th>Principal</th><th>Juros</th><th>Parcela</th><th>Saldo</th></tr></thead><tbody>
<?php foreach ($plano['tabela'] as $p): ?><tr><td><?= (int) $p['numero'] ?></td><td><?= e(data_br($p['vencimento'])) ?></td><td><?= e(money($p['principal'])) ?></td><td><?= e(money($p['juros'])) ?></td><td><?= e(money($p['valor'])) ?></td><td><?= e(money($p['saldo'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p class="text-muted mb-0">Plano indisponível até que a validação jurídica seja concluída.</p><?php endif; ?>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Aditivos do contrato</div><div class="card-body table-responsive">
<table class="table table-sm table-erp"><thead><tr><th>Data</th><th>Contrato</th><th>Descrição</th></tr></thead><tbody>
<?php foreach ($aditivos as $a): ?><tr><td><?= e(data_br($a['created_at'])) ?></td><td><a href="<?= e(base_url('/contratos/' . $a['contrato_id'])) ?>"><?= e($a['contrato_numero']) ?></a></td><td><?= e($a['descricao']) ?></td></tr><?php endforeach; ?>
<?php if ($aditivos === []): ?><tr><td colspan="3" class="text-muted">Nenhum aditivo vinculado.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
</div>
</div>
