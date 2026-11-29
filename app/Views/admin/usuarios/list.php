<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Usuários e permissões</h2><div class="page-subtitle">Perfis, acessos e autorizações individuais.</div></div>
    <?php if (can('usuarios', 'criar')): ?><a href="<?= e(base_url('/usuarios/novo')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo usuário</a><?php endif; ?>
</div>
<div class="card card-erp"><div class="card-body">
    <table class="table table-hover table-erp datatable w-100">
        <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Status</th><th>Último acesso</th><th class="text-end">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['nome']) ?></td><td><?= e($row['email']) ?></td><td><?= e($row['perfil']) ?></td>
                <td><span class="badge <?= (int) $row['ativo'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $row['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                <td><?= e($row['ultimo_acesso'] ?? '-') ?></td>
                <td class="text-end text-nowrap">
                    <?php if (can('usuarios', 'editar')): ?>
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/usuarios/' . $row['id'] . '/editar')) ?>"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline" action="<?= e(base_url('/usuarios/' . $row['id'] . '/alternar')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" title="Ativar/inativar"><i class="bi bi-toggle-on"></i></button></form>
                    <?php endif; ?>
                    <?php if (can('usuarios', 'excluir')): ?>
                        <form method="post" class="d-inline" action="<?= e(base_url('/usuarios/' . $row['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Excluir usuário?"><i class="bi bi-trash"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></div>
