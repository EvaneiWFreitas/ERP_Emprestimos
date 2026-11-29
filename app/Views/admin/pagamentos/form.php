<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Encargos de mora calculados somente se o produto estiver juridicamente validado.</div></div><a href="<?= e(base_url('/pagamentos')) ?>" class="btn btn-outline-secondary">Voltar</a></div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/pagamentos/salvar')) ?>"><?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Empréstimo *</label><select name="emprestimo_id" id="emprestimo" class="form-select" required><option value="">Selecione...</option><?php foreach ($emprestimos as $e): ?><option value="<?= $e['id'] ?>" <?= (int) $emprestimoId === (int) $e['id'] ? 'selected' : '' ?>><?= e($e['numero']) ?> - <?= e($e['cliente_nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Parcela</label><select name="parcela_id" id="parcela" class="form-select"><option value="">Pagamento sem parcela específica</option><?php foreach ($parcelas as $p): ?><option value="<?= $p['id'] ?>" <?= (int) ($previa['parcela']['id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>#<?= (int) $p['numero'] ?> · vence <?= e(data_br($p['vencimento'])) ?> · <?= e(money($p['valor_parcela'])) ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label">Tipo</label><select name="tipo" class="form-select"><option value="PARCELA">Parcela</option><option value="ANTECIPADO">Antecipado</option><option value="QUITACAO">Quitação</option></select></div>
<div class="col-md-2"><label class="form-label">Data *</label><input type="date" name="data_pagamento" class="form-control" value="<?= e(date('Y-m-d')) ?>" required></div>
<div class="col-md-3"><label class="form-label">Valor</label><input type="number" step="0.01" name="valor" class="form-control" value="<?= e($previa['total'] ?? '') ?>"></div>
<div class="col-md-3"><label class="form-label">Juros de mora (calculado)</label><input class="form-control" value="<?= e(money($previa['encargos']['juros'] ?? 0)) ?>" disabled></div>
<div class="col-md-3"><label class="form-label">Multa (calculada)</label><input class="form-control" value="<?= e(money($previa['encargos']['multa'] ?? 0)) ?>" disabled></div>
<div class="col-md-3"><label class="form-label">Desconto</label><input type="number" step="0.01" min="0" name="desconto" class="form-control" value="0"></div>
<div class="col-12"><label class="form-label">Justificativa do desconto (obrigatória se houver desconto)</label><input name="justificativa_desconto" class="form-control" maxlength="255"></div>
<div class="col-md-3"><label class="form-label">Meio</label><select name="meio_pagamento" class="form-select"><?php foreach (['PIX', 'TED', 'TRANSFERENCIA', 'DINHEIRO', 'CARTAO', 'BOLETO'] as $m): ?><option value="<?= $m ?>"><?= e($m) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Referência</label><input name="referencia" class="form-control" maxlength="120"></div>
<div class="col-md-3"><label class="form-label">Conta bancária</label><select name="conta_bancaria_id" class="form-select"><option value="">Nenhuma</option><?php foreach ($contas as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['banco']) ?> / <?= e($c['agencia']) ?> / <?= e($c['conta']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Caixa</label><select name="caixa_id" class="form-select"><option value="">Nenhum</option><?php foreach ($caixas as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-12"><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="2"></textarea></div>
</div>
<?php if ($previa): ?><div class="alert alert-info mt-3"><strong>Memória de cálculo:</strong> <?= e($previa['encargos']['memoria']) ?></div><?php endif; ?>
<div class="mt-4"><button class="btn btn-primary">Confirmar pagamento</button></div>
</form>
</div></div>
<script>
document.getElementById('emprestimo').addEventListener('change', function () {
    if (this.value) window.location.href = <?= json_encode(base_url('/pagamentos/novo'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '?emprestimo_id=' + encodeURIComponent(this.value);
});
</script>
