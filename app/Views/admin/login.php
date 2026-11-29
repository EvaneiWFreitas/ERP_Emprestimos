<h2 class="h5 mb-4">Acessar o sistema</h2>
<form method="post" action="<?= e(base_url('/login')) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">E-mail</label>
        <input type="email" name="email" class="form-control" value="<?= e(old('email')) ?>" required autocomplete="username">
    </div>
    <div class="mb-3">
        <label class="form-label">Senha</label>
        <input type="password" name="senha" class="form-control" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
</form>
<div class="text-center mt-3"><a href="<?= e(base_url('/recuperar')) ?>" class="small">Esqueci minha senha</a> · <a href="<?= e(base_url('/site')) ?>" class="small">Site público</a></div>
