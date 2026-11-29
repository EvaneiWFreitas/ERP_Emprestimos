<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($emprestimo['cliente_nome']) ?> · <?= e(DocumentValidator::formatar($emprestimo['cpf_cnpj'])) ?></div></div>
    <div class="d-flex gap-2"><a href="<?= e(base_url('/emprestimos')) ?>" class="btn btn-outline-secondary">Voltar</a>
    <?php if (can('emprestimos', 'editar')): ?><a href="<?= e(base_url('/emprestimos/' . $emprestimo['id'] . '/editar')) ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Editar</a><?php endif; ?>
    <?php if (can('emprestimos', 'excluir')): ?><a href="<?= e(base_url('/emprestimos/' . $emprestimo['id'] . '/confirmar-exclusao')) ?>" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Excluir</a><?php endif; ?>
    <?php if (can('renegociacoes', 'criar') && !in_array($emprestimo['status'], ['QUITADO', 'CANCELADO'], true)): ?><a href="<?= e(base_url('/renegociacoes/novo?emprestimo_id=' . $emprestimo['id'])) ?>" class="btn btn-outline-primary">Renegociar</a><?php endif; ?>
    <?php if (can('emprestimos', 'cancelar') && !in_array($emprestimo['status'], ['QUITADO', 'CANCELADO'], true)): ?><form method="post" action="<?= e(base_url('/emprestimos/' . $emprestimo['id'] . '/cancelar')) ?>"><?= csrf_field() ?><button class="btn btn-outline-danger" data-confirm="Cancelar empréstimo?">Cancelar</button></form><?php endif; ?></div>
</div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-erp h-100"><div class="card-header">Dados da operação</div><div class="card-body">
<p><strong>Status:</strong> <?= e($emprestimo['status']) ?></p>
<p><strong>Produto:</strong> <?= e($emprestimo['produto_nome'] ?? '-') ?></p>
<p><strong>Valor aprovado:</strong> <?= e(money($emprestimo['valor_aprovado'])) ?></p>
<p><strong>Taxa mensal:</strong> <?= e($emprestimo['taxa_mensal']) ?>% · <strong>Anual:</strong> <?= e($emprestimo['taxa_anual']) ?>%</p>
<p><strong>Método:</strong> <?= e($emprestimo['metodo']) ?> · <strong>Parcelas:</strong> <?= (int) $emprestimo['parcelas'] ?></p>
<p><strong>Liberação:</strong> <?= e(data_br($emprestimo['data_liberacao'])) ?> · <strong>1º venc.:</strong> <?= e(data_br($emprestimo['primeiro_vencimento'])) ?></p>
<p><strong>Valor da parcela:</strong> <?= e(money($emprestimo['valor_parcela'])) ?></p>
<p><strong>Juros contratuais:</strong> <?= e(money($emprestimo['valor_juros'] ?? 0)) ?></p>
<p><strong>Total a pagar:</strong> <?= e(money($emprestimo['total_a_pagar'])) ?></p>
<p><strong>Total pago:</strong> <?= e(money($totalPago)) ?></p>
<p><strong>Saldo em aberto:</strong> <?= e(money($saldo)) ?></p>
</div></div></div>
<div class="col-lg-8"><div class="card card-erp"><div class="card-header">Parcelas</div><div class="card-body table-responsive">
<table class="table table-sm table-erp"><thead><tr><th>#</th><th>Vencimento</th><th>Principal</th><th>Juros</th><th>Parcela</th><th>Pago</th><th>Mora</th><th>Situação</th></tr></thead><tbody>
<?php foreach ($parcelas as $p): ?><tr>
<td><?= (int) $p['numero'] ?></td><td><?= e(data_br($p['vencimento'])) ?></td>
<td><?= e(money($p['valor_principal'])) ?></td><td><?= e(money($p['valor_juros'])) ?></td>
<td><?= e(money($p['valor_parcela'])) ?></td><td><?= e(money($p['valor_pago'])) ?></td>
<td><?= e(money($p['juros_mora'] + $p['multa'])) ?></td>
<td><span class="badge bg-<?= $p['situacao'] === 'PAGA' ? 'success' : ($p['situacao'] === 'VENCIDA' ? 'danger' : 'warning') ?>"><?= e($p['situacao']) ?></span></td>
</tr><?php endforeach; ?>
<?php if ($parcelas === []): ?><tr><td colspan="8" class="text-muted text-center py-3">Nenhuma parcela gerada.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Pagamentos confirmados</div><div class="card-body table-responsive">
<table class="table table-sm"><thead><tr><th>Número</th><th>Data</th><th>Valor</th><th>Meio</th><th>Tipo</th></tr></thead><tbody>
<?php foreach ($pagamentos as $p): ?><tr><td><?= e($p['numero']) ?></td><td><?= e(data_br($p['data_pagamento'])) ?></td><td><?= e(money($p['valor'])) ?></td><td><?= e($p['meio_pagamento']) ?></td><td><?= e($p['tipo']) ?></td></tr><?php endforeach; ?>
<?php if ($pagamentos === []): ?><tr><td colspan="5" class="text-muted">Nenhum pagamento.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Contratos</div><div class="card-body">
<?php foreach ($contratos as $c): ?><p><a href="<?= e(base_url('/contratos/' . $c['id'])) ?>"><?= e($c['numero']) ?></a> · <?= e($c['status']) ?></p><?php endforeach; ?>
<?php if ($contratos === []): ?><p class="text-muted">Nenhum contrato gerado.</p><?php if (can('contratos', 'criar')): ?><form method="post" action="<?= e(base_url('/contratos/gerar')) ?>"><?= csrf_field() ?><input type="hidden" name="emprestimo_id" value="<?= (int) $emprestimo['id'] ?>"><button class="btn btn-primary">Gerar contrato</button></form><?php endif; ?><?php endif; ?>
</div></div>
</div>
</div>
