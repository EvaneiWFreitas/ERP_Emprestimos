<h2 class="h5 mb-3">Recuperar senha</h2>
<p class="text-muted small">Enviaremos um link válido por 30 minutos para o e-mail cadastrado.</p>
<form method="post" action="<?= e(base_url('/recuperar')) ?>">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" required></div>
    <button class="btn btn-primary w-100">Enviar instruções</button>
</form>
<div class="text-center mt-3"><a href="<?= e(base_url('/login')) ?>" class="small">Voltar ao login</a></div>
