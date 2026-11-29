<?php $id = (int) ($row['id'] ?? 0); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Perfil e permissões individuais.</div></div>
    <a href="<?= e(base_url('/usuarios')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/usuarios/salvar')) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nome *</label><input class="form-control" name="nome" value="<?= e(old('nome', $row['nome'] ?? '')) ?>" required></div>
        <div class="col-md-6"><label class="form-label">E-mail *</label><input type="email" class="form-control" name="email" value="<?= e(old('email', $row['email'] ?? '')) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Perfil *</label><select class="form-select" name="perfil_id" required>
            <?php foreach ($profiles as $profile): ?><option value="<?= (int) $profile['id'] ?>" <?= (int) old('perfil_id', $row['perfil_id'] ?? 0) === (int) $profile['id'] ? 'selected' : '' ?>><?= e($profile['nome']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-4"><label class="form-label">Senha <?= $id > 0 ? '(deixe em branco para manter)' : '*' ?></label><input type="password" class="form-control" name="senha" <?= $id === 0 ? 'required' : '' ?> minlength="8"></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="ativo" value="1" <?= (int) old('ativo', $row['ativo'] ?? 1) === 1 ? 'checked' : '' ?>><label class="form-check-label">Ativo</label></div></div>
    </div>
    <h5 class="mt-4">Permissões adicionais</h5>
    <p class="text-muted small">O perfil já concede permissões. Marque aqui acessos individualmente.</p>
    <div class="row">
        <?php $moduloAtual = ''; foreach ($permissions as $permission): ?>
            <?php if ($permission['modulo'] !== $moduloAtual): $moduloAtual = $permission['modulo']; ?>
                <div class="col-md-3 mt-3"><strong class="text-capitalize"><?= e($moduloAtual) ?></strong></div>
            <?php endif; ?>
            <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="permissoes[]" value="<?= (int) $permission['id'] ?>" id="perm<?= (int) $permission['id'] ?>" <?= in_array((int) $permission['id'], $selected, true) ? 'checked' : '' ?>><label class="form-check-label small" for="perm<?= (int) $permission['id'] ?>"><?= e($permission['acao']) ?></label></div></div>
        <?php endforeach; ?>
    </div>
    <div class="mt-4"><button class="btn btn-primary">Salvar usuário</button></div>
</form>
</div></div>
