<h2 class="h5 mb-3">Definir nova senha</h2>
<form method="post" action="<?= e(base_url('/redefinir')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3"><label class="form-label">Nova senha (mín. 8 caracteres)</label><input type="password" name="senha" class="form-control" minlength="8" required></div>
    <button class="btn btn-primary w-100">Salvar nova senha</button>
</form>
