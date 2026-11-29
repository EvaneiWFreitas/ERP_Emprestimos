<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Clientes</h2><div class="page-subtitle">Cadastro único para pessoa física e jurídica.</div></div>
    <?php if (can('clientes', 'criar')): ?><a href="<?= e(base_url('/clientes/novo')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo cliente</a><?php endif; ?>
</div>
<div class="card card-erp"><div class="card-body">
<form class="row g-2 mb-3" method="get">
    <div class="col-md-4"><input name="q" class="form-control" placeholder="Nome, CPF/CNPJ ou código" value="<?= e($filtros['q']) ?>"></div>
    <div class="col-md-2"><select name="tipo" class="form-select"><option value="">Todos</option><option value="PF" <?= $filtros['tipo'] === 'PF' ? 'selected' : '' ?>>Pessoa física</option><option value="PJ" <?= $filtros['tipo'] === 'PJ' ? 'selected' : '' ?>>Pessoa jurídica</option></select></div>
    <div class="col-md-2"><select name="status" class="form-select"><option value="">Todos</option><option value="ativo" <?= $filtros['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option><option value="inativo" <?= $filtros['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option><option value="bloqueado" <?= $filtros['status'] === 'bloqueado' ? 'selected' : '' ?>>Bloqueado</option></select></div>
    <div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div>
</form>
<div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
    <thead><tr><th>Código</th><th>Nome</th><th>Tipo</th><th>CPF/CNPJ</th><th>Telefone</th><th>Status</th><th>Operações</th><th class="text-end">Ações</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= e($row['codigo']) ?></td>
            <td><a href="<?= e(base_url('/clientes/' . $row['id'])) ?>"><?= e($row['nome']) ?></a></td>
            <td><?= e($row['tipo']) ?></td><td><?= e(DocumentValidator::formatar($row['cpf_cnpj'])) ?></td>
            <td><?= e($row['telefone'] ?: '-') ?></td>
            <td><span class="badge bg-<?= $row['status'] === 'ativo' ? 'success' : ($row['status'] === 'bloqueado' ? 'danger' : 'secondary') ?>"><?= e($row['status']) ?></span></td>
            <td><?= (int) $row['emprestimos'] ?></td>
            <td class="text-end text-nowrap">
                <?php if (can('clientes', 'editar')): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/clientes/' . $row['id'] . '/editar')) ?>"><i class="bi bi-pencil"></i></a><?php endif; ?>
                <?php if (can('clientes', 'excluir')): ?><form method="post" class="d-inline" action="<?= e(base_url('/clientes/' . $row['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Excluir ou inativar cliente?"><i class="bi bi-trash"></i></button></form><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
</div></div>
