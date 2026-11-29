<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Altere os dados, regenere chaves ou exclua esta licença.</div></div>
    <a href="<?= e(base_url('/licenciamento')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="alert <?= ($validacao['valida'] ?? false) ? 'alert-success' : 'alert-danger' ?>">Validação: <?= e($validacao['motivo'] ?? '') ?></div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/licenciamento/' . $licenca['id'] . '/salvar')) ?>" class="row g-3"><?= csrf_field() ?>
<div class="col-md-6"><label class="form-label" for="edit_proprietario">Proprietário</label><input id="edit_proprietario" name="proprietario" class="form-control" value="<?= e($licenca['proprietario'] ?? '') ?>" required></div>
<div class="col-md-6"><label class="form-label" for="edit_empresa">Empresa licenciada</label><input id="edit_empresa" name="empresa_licenciada" class="form-control" value="<?= e($licenca['empresa_licenciada'] ?? '') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="edit_cnpj">CNPJ</label><input id="edit_cnpj" name="cnpj" class="form-control" value="<?= e($licenca['cnpj'] ?? '') ?>" maxlength="20"></div>
<div class="col-md-4"><label class="form-label" for="edit_chave">Chave</label><input id="edit_chave" name="chave" class="form-control" value="<?= e($licenca['chave'] ?? '') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="edit_installation">Installation ID</label><input id="edit_installation" name="installation_id" class="form-control" value="<?= e($licenca['installation_id'] ?? '') ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_ativacao">Ativação</label><input id="edit_ativacao" name="data_ativacao" type="datetime-local" class="form-control" value="<?= e($licenca['data_ativacao_input'] ?? '') ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_vencimento">Vencimento</label><input id="edit_vencimento" name="data_vencimento" type="datetime-local" class="form-control" value="<?= e($licenca['data_vencimento_input'] ?? '') ?>" required></div>
<div class="col-md-2"><label class="form-label" for="edit_dias">Dias contratados</label><input id="edit_dias" name="dias_contratados" type="number" class="form-control" min="1" max="3650" value="<?= (int) ($licenca['dias_contratados'] ?? 1) ?>" required></div>
<div class="col-md-2"><label class="form-label" for="edit_status">Status</label><select id="edit_status" name="status" class="form-select"><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= ($licenca['status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="edit_email">E-mail de suporte</label><input id="edit_email" name="email_suporte" type="email" class="form-control" value="<?= e($licenca['email_suporte'] ?? '') ?>"></div>
<div class="col-md-8"><label class="form-label" for="edit_assinatura">Assinatura digital (<?= strlen((string) ($licenca['assinatura'] ?? '')) ?> caracteres)</label><textarea id="edit_assinatura" class="form-control" rows="2" readonly><?= e($licenca['assinatura'] ?? '') ?></textarea></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Salvar alterações</button><button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('edit_assinatura').select();document.execCommand('copy')">Copiar assinatura</button></div>
</form>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Chaves e assinatura</div><div class="card-body d-flex flex-wrap gap-2">
<form method="post" action="<?= e(base_url('/licenciamento/' . $licenca['id'] . '/gerar-chaves')) ?>"><?= csrf_field() ?><button class="btn btn-outline-primary" onclick="return confirm('Gerar nova chave e novo Installation ID? A licença atual será reassinada.')"><i class="bi bi-arrow-repeat me-1"></i>Gerar novas chaves</button></form>
<form method="post" action="<?= e(base_url('/licenciamento/' . $licenca['id'] . '/assinar')) ?>"><?= csrf_field() ?><button class="btn btn-outline-info" onclick="return confirm('Regenerar a assinatura digital com os dados atuais?')"><i class="bi bi-key me-1"></i>Gerar nova assinatura</button></form>
<?php if (can('licenciamento', 'excluir')): ?><form method="post" action="<?= e(base_url('/licenciamento/' . $licenca['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-outline-danger" onclick="return confirm('Excluir permanentemente esta licença?')"><i class="bi bi-trash me-1"></i>Excluir licença</button></form><?php endif; ?>
</div></div>
