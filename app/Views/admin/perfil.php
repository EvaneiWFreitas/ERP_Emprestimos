<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Meu perfil</h2><div class="page-subtitle">Dados do usuário e situação da licença.</div></div>
    <a href="<?= e(base_url('/dashboard')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="row g-3">
    <div class="col-md-6"><div class="card card-erp"><div class="card-header">Dados pessoais</div><div class="card-body">
        <p><strong>Nome:</strong> <?= e($usuario['nome'] ?? '') ?></p>
        <p><strong>E-mail:</strong> <?= e($usuario['email'] ?? '') ?></p>
        <p><strong>Perfil:</strong> <?= e($usuario['perfil'] ?? '') ?></p>
        <p><strong>Último acesso:</strong> <?= e($usuario['ultimo_acesso'] ?? '-') ?></p>
    </div></div></div>
    <div class="col-md-6"><div class="card card-erp"><div class="card-header">Licença</div><div class="card-body">
        <p><strong>Status:</strong> <?= e($licenca['status']) ?></p>
        <p><strong>Vencimento:</strong> <?= e(data_br($licenca['linha']['data_vencimento'] ?? null)) ?></p>
        <p><strong>Dias restantes:</strong> <?= (int) $licenca['dias_restantes'] ?></p>
        <p class="text-muted small"><?= e($licenca['motivo']) ?></p>
    </div></div></div>
</div>
<div class="card card-erp mt-3"><div class="card-header">Alterar senha</div><div class="card-body">
    <form method="post" action="<?= e(base_url('/perfil/senha')) ?>" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-4"><label class="form-label">Senha atual</label><input type="password" name="senha_atual" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Nova senha</label><input type="password" name="senha_nova" class="form-control" minlength="8" required></div>
        <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary">Salvar senha</button></div>
    </form>
</div></div>
