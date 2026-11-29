<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Contratações online</h2><div class="page-subtitle">Mensagens e solicitações enviadas pelo formulário público de empréstimos.</div></div>
</div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 mb-3">
    <div class="col-md-5"><input name="q" class="form-control" value="<?= e($busca) ?>" placeholder="Buscar protocolo, nome, e-mail ou documento"></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="">Todos os status</option><?php foreach (['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'APROVADA', 'REPROVADA'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button> <a href="<?= e(base_url('/contratacoes-online')) ?>" class="btn btn-outline-secondary">Limpar</a></div>
</form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
<thead><tr><th>Protocolo</th><th>Solicitante</th><th>Produto</th><th>Valor</th><th>Status</th><th>Recebida em</th><th>Ações</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr>
    <td><a href="<?= e(base_url('/contratacoes-online/' . $row['id'])) ?>"><?= e($row['protocolo']) ?></a></td>
    <td><?= e($row['nome']) ?><div class="small text-muted"><?= e($row['email']) ?></div></td>
    <td><?= e($row['produto_nome'] ?? '-') ?></td>
    <td><?= e(money($row['valor_solicitado'])) ?></td>
    <td><span class="badge bg-<?= $row['status'] === 'APROVADA' ? 'success' : ($row['status'] === 'REPROVADA' ? 'danger' : 'warning') ?>"><?= e($row['status']) ?></span></td>
    <td><?= e(data_br($row['created_at'])) ?></td>
    <td class="text-nowrap">
        <a href="<?= e(base_url('/contratacoes-online/' . $row['id'])) ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
        <?php if (can('solicitacoes', 'editar')): ?><a href="<?= e(base_url('/contratacoes-online/' . $row['id'] . '/editar')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a><?php endif; ?>
        <?php if (can('solicitacoes', 'excluir')): ?><form method="post" action="<?= e(base_url('/contratacoes-online/' . $row['id'] . '/excluir')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir esta contratação online?')"><i class="bi bi-trash"></i></button></form><?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
<?php if ($rows === []): ?><tr><td colspan="7" class="text-center text-muted py-4">Nenhuma contratação online encontrada.</td></tr><?php endif; ?>
</tbody>
</table></div>
</div></div>
