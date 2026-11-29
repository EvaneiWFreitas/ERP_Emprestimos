<?php
/** @var string $nomeSistema @var string $logo @var string $favicon */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="page-title">Identidade do site</h2>
        <div class="page-subtitle">Gerencie o nome exibido no sistema, a logo e o ícone da aba do navegador.</div>
    </div>
    <a href="<?= e(base_url('/site-admin')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>
<div class="card card-erp anim-in">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" action="<?= e(base_url('/site-admin/identidade/salvar')) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nome_sistema">Nome do sistema <span class="text-danger">*</span></label>
                    <input class="form-control" type="text" id="nome_sistema" name="nome_sistema" maxlength="120" required value="<?= e(old('nome_sistema', $nomeSistema)) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="favicon">Ícone da aba do navegador</label>
                    <input class="form-control" type="file" id="favicon" name="favicon" accept=".png,.jpg,.jpeg,.ico,image/png,image/jpeg,image/x-icon">
                    <div class="form-text">PNG, JPG ou ICO até 2 MB.</div>
                    <?php if ($favicon !== ''): ?>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="<?= e(asset($favicon)) ?>" alt="Ícone atual" style="width:32px;height:32px;object-fit:contain">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remover_favicon" name="remover_favicon" value="1">
                                <label class="form-check-label" for="remover_favicon">Remover ícone atual</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="logo">Logo do sistema</label>
                    <input class="form-control" type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                    <div class="form-text">PNG, JPG ou WebP até 2 MB. Exibida no painel, no login e no site público.</div>
                    <?php if ($logo !== ''): ?>
                        <div class="mt-2 d-flex align-items-center gap-3">
                            <img src="<?= e(asset($logo)) ?>" alt="Logo atual" style="max-height:48px;max-width:180px;object-fit:contain">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remover_logo" name="remover_logo" value="1">
                                <label class="form-check-label" for="remover_logo">Remover logo atual</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Salvar identidade</button>
                <a href="<?= e(base_url('/site-admin')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
