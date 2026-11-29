<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($emprestimo['cliente_nome']) ?> · produto <?= e($emprestimo['produto_nome'] ?? '-') ?></div></div>
    <a href="<?= e(base_url('/emprestimos/' . $emprestimo['id'])) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/emprestimos/' . $emprestimo['id'] . '/salvar')) ?>"><?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-3"><label class="form-label" for="edit_status">Status</label><select id="edit_status" name="status" class="form-select"><?php foreach (['ANALISE', 'APROVADO', 'LIBERADO', 'QUITADO', 'CANCELADO', 'RENEGOCIADO'] as $s): ?><option value="<?= $s ?>" <?= $emprestimo['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label" for="edit_valor_aprovado">Valor aprovado (R$)</label><input id="edit_valor_aprovado" name="valor_aprovado" type="number" step="0.01" min="0" class="form-control" value="<?= e($emprestimo['valor_aprovado']) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_taxa_mensal">Taxa mensal (%)</label><input id="edit_taxa_mensal" name="taxa_mensal" type="number" step="0.00001" min="0" class="form-control" value="<?= e($emprestimo['taxa_mensal']) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_taxa_anual">Taxa anual (%)</label><input id="edit_taxa_anual" name="taxa_anual" type="number" step="0.00001" min="0" class="form-control" value="<?= e($emprestimo['taxa_anual']) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_valor_parcela">Valor da parcela (R$)</label><input id="edit_valor_parcela" name="valor_parcela" type="number" step="0.01" min="0" class="form-control" value="<?= e($emprestimo['valor_parcela']) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_valor_juros">Juros contratuais (R$)</label><input id="edit_valor_juros" name="valor_juros" type="number" step="0.01" min="0" class="form-control" value="<?= e($emprestimo['valor_juros'] ?? 0) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_total">Total a pagar (R$)</label><input id="edit_total" name="total_a_pagar" type="number" step="0.01" min="0" class="form-control" value="<?= e($emprestimo['total_a_pagar']) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="edit_parcelas">Parcelas geradas</label><input id="edit_parcelas" class="form-control" value="<?= (int) $emprestimo['parcelas'] ?>" disabled></div>
<div class="col-md-6"><label class="form-label" for="edit_liberacao">Data de liberação</label><input id="edit_liberacao" name="data_liberacao" type="date" class="form-control" value="<?= e($emprestimo['data_liberacao']) ?>" required></div>
<div class="col-md-6"><label class="form-label" for="edit_vencimento">Primeiro vencimento</label><input id="edit_vencimento" name="primeiro_vencimento" type="date" class="form-control" value="<?= e($emprestimo['primeiro_vencimento']) ?>" required></div>
<div class="col-12"><label class="form-label" for="edit_garantias">Garantias</label><textarea id="edit_garantias" name="garantias" class="form-control" rows="3"><?= e($emprestimo['garantias'] ?? '') ?></textarea></div>
<div class="col-12"><label class="form-label" for="edit_observacoes">Observações</label><textarea id="edit_observacoes" name="observacoes" class="form-control" rows="3"><?= e($emprestimo['observacoes'] ?? '') ?></textarea></div>
<div class="col-12"><div class="alert alert-info mb-0">A edição não recalcula as parcelas já geradas. Para alterar o plano, use renegociação.</div></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Salvar alterações</button><a href="<?= e(base_url('/emprestimos/' . $emprestimo['id'])) ?>" class="btn btn-outline-secondary">Cancelar</a></div>
</form>
</div></div>
