<?php /** @var array $licenca */ ?>
<div class="row justify-content-center"><div class="col-lg-8">
<div class="card card-erp border-warning">
    <div class="card-body text-center p-5">
        <i class="bi bi-lock-fill display-3 text-warning"></i>
        <h2 class="mt-3">Licença irregular</h2>
        <p class="lead"><?= e($licenca['motivo'] ?? 'Licença inválida.') ?></p>
        <p class="text-muted">As operações financeiras foram bloqueadas para proteger os dados. Consultas, renovação e exportação permanecem disponíveis.</p>
        <a class="btn btn-primary" href="<?= e(base_url('/licenciamento')) ?>"><i class="bi bi-key"></i> Regularizar licença</a>
    </div>
</div>
</div></div>
