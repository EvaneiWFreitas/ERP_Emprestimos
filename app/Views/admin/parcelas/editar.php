<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($parcela['cliente_nome']) ?> · <?= e($parcela['emprestimo_numero']) ?></div></div><a href="<?= e(base_url('/parcelas')) ?>" class="btn btn-outline-secondary">Voltar</a></div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/parcelas/salvar')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $parcela['id'] ?>">
<div class="row g-3"><div class="col-md-4"><label class="form-label">Vencimento</label><input type="date" name="vencimento" class="form-control" value="<?= e($parcela['vencimento']) ?>" required></div>
<div class="col-md-4"><label class="form-label">Situação atual</label><input class="form-control" value="<?= e($parcela['situacao']) ?>" disabled></div>
<div class="col-md-4"><label class="form-label">Valor da parcela</label><input class="form-control" value="<?= e(money($parcela['valor_parcela'])) ?>" disabled></div>
<div class="col-12"><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="3"><?= e($parcela['observacoes'] ?? '') ?></textarea></div>
</div><div class="mt-4"><button class="btn btn-primary">Salvar</button></div>
</form>
</div></div>
