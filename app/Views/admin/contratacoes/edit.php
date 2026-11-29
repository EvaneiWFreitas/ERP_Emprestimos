<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Protocolo <?= e($row['protocolo']) ?> · origem site público</div></div>
    <a href="<?= e(base_url('/contratacoes-online/' . $row['id'])) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/contratacoes-online/' . $row['id'] . '/salvar')) ?>"><?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="edit_produto">Produto</label><select id="edit_produto" name="produto_id" class="form-select"><option value="0">Sem produto definido</option><?php foreach ($produtos as $p): ?><option value="<?= e($p['id']) ?>" <?= (int) $row['produto_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label" for="edit_tipo">Tipo de cliente</label><select id="edit_tipo" name="tipo_cliente" class="form-select"><option value="PF" <?= $row['tipo_cliente'] === 'PF' ? 'selected' : '' ?>>Pessoa física</option><option value="PJ" <?= $row['tipo_cliente'] === 'PJ' ? 'selected' : '' ?>>Pessoa jurídica</option></select></div>
<div class="col-md-3"><label class="form-label" for="edit_status">Status</label><select id="edit_status" name="status" class="form-select"><?php foreach (['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'APROVADA', 'REPROVADA'] as $s): ?><option value="<?= $s ?>" <?= $row['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="edit_nome">Nome completo / razão social</label><input id="edit_nome" name="nome" class="form-control" value="<?= e($row['nome']) ?>" required></div>
<div class="col-md-6"><label class="form-label" for="edit_documento">CPF / CNPJ</label><input id="edit_documento" name="cpf_cnpj" class="form-control" value="<?= e($row['cpf_cnpj']) ?>" required></div>
<div class="col-md-6"><label class="form-label" for="edit_email">E-mail</label><input id="edit_email" name="email" type="email" class="form-control" value="<?= e($row['email']) ?>" required></div>
<div class="col-md-6"><label class="form-label" for="edit_telefone">Telefone</label><input id="edit_telefone" name="telefone" class="form-control" value="<?= e($row['telefone']) ?>"></div>
<div class="col-md-4"><label class="form-label" for="edit_valor">Valor solicitado (R$)</label><input id="edit_valor" name="valor_solicitado" type="number" step="0.01" min="0.01" class="form-control" value="<?= e($row['valor_solicitado']) ?>" required></div>
<div class="col-md-4"><label class="form-label" for="edit_renda">Renda / faturamento (R$)</label><input id="edit_renda" name="renda_faturamento" type="number" step="0.01" min="0" class="form-control" value="<?= e($row['renda_faturamento']) ?>" required></div>
<div class="col-md-4"><label class="form-label" for="edit_finalidade">Finalidade</label><input id="edit_finalidade" name="finalidade" class="form-control" value="<?= e($row['finalidade']) ?>" required></div>
<div class="col-12"><label class="form-label" for="edit_observacoes">Mensagem / observações</label><textarea id="edit_observacoes" name="observacoes" class="form-control" rows="5"><?= e($row['observacoes']) ?></textarea></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Salvar alterações</button><a href="<?= e(base_url('/contratacoes-online/' . $row['id'])) ?>" class="btn btn-outline-secondary">Cancelar</a></div>
</form>
</div></div>
