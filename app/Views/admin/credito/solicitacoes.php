<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Solicitações de crédito</h2><div class="page-subtitle">Fluxo de análise com validação jurídica antes da conversão em empréstimo.</div></div>
    <?php if (can('solicitacoes', 'criar')): ?><a href="<?= e(base_url('/solicitacoes/novo')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nova solicitação</a><?php endif; ?>
</div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 mb-3">
    <div class="col-md-3"><select name="status" class="form-select"><option value="">Todos os status</option><?php foreach (['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'APROVADA', 'REPROVADA'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><select name="origem" class="form-select"><option value="">Todas as origens</option><?php foreach (['SITE' => 'Site público', 'INTERNO' => 'Interno'] as $valor => $rotulo): ?><option value="<?= e($valor) ?>" <?= $origem === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div>
</form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
<thead><tr><th>Protocolo</th><th>Cliente</th><th>Produto</th><th>Valor</th><th>Origem</th><th>Status</th><th>Análises</th><th>Criada em</th><th class="text-end">Ações</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr>
    <td><a href="<?= e(base_url('/solicitacoes/' . $row['id'])) ?>"><?= e($row['protocolo']) ?></a></td>
    <td><?= e($row['nome']) ?><div class="small text-muted"><?= e($row['cliente_codigo'] ?? '') ?></div></td>
    <td><?= e($row['produto_nome'] ?? '-') ?></td>
    <td><?= e(money($row['valor_solicitado'])) ?></td>
    <td><?= e($row['origem']) ?></td>
    <td><span class="badge bg-<?= in_array($row['status'], ['APROVADA'], true) ? 'success' : ($row['status'] === 'REPROVADA' ? 'danger' : 'warning') ?>"><?= e($row['status']) ?></span></td>
    <td><?= (int) $row['analises'] ?></td>
    <td><?= e(data_br($row['created_at'])) ?></td>
    <td class="text-end text-nowrap"><?php if (can('solicitacoes', 'excluir')): ?><a href="<?= e(base_url('/solicitacoes/' . $row['id'] . '/confirmar-exclusao')) ?>" class="btn btn-sm btn-outline-danger" title="Excluir solicitação"><i class="bi bi-trash me-1"></i>Excluir</a><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table></div>
</div></div>
