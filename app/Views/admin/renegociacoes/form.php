<div class="d-flex justify-content-between align-items-center mb-3">
<div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">O plano é recalculado com AmortizationService e a validação jurídica é exigida na aprovação.</div></div>
<a href="<?= e(base_url('/renegociacoes')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/renegociacoes/salvar')) ?>">
<?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Empréstimo *</label><select name="emprestimo_id" id="emprestimo_id" class="form-select" required>
<option value="">Selecione...</option>
<?php foreach ($emprestimos as $emp): ?><option value="<?= (int) $emp['id'] ?>" <?= $emprestimo && (int) $emprestimo['id'] === (int) $emp['id'] ? 'selected' : '' ?>><?= e($emp['numero']) ?> · <?= e($emp['cliente_nome']) ?> · <?= e(money($emp['valor_aprovado'])) ?></option><?php endforeach; ?>
</select></div>
<div class="col-md-3"><label class="form-label">Novo valor *</label><input type="number" step="0.01" min="0.01" name="valor_novo" class="form-control" value="<?= $emprestimo ? e($emprestimo['valor_aprovado']) : '' ?>" required></div>
<div class="col-md-3"><label class="form-label">Novo prazo (parcelas) *</label><input type="number" min="1" max="360" name="parcelas" class="form-control" value="<?= $emprestimo ? (int) $emprestimo['parcelas'] : '' ?>" required></div>
<div class="col-md-4"><label class="form-label">Primeiro vencimento *</label><input type="date" name="novo_vencimento" class="form-control" value="<?= e(date('Y-m-d', strtotime('+1 month'))) ?>" required></div>
<div class="col-12"><label class="form-label">Acordo *</label><textarea name="acordo" class="form-control" rows="3" required placeholder="Resuma as condições negociadas com o cliente"></textarea></div>
</div>
<?php if ($emprestimo): ?>
<div class="alert alert-info mt-3 mb-0">
<strong>Empréstimo selecionado:</strong> <?= e($emprestimo['produto_nome'] ?? '-') ?> ·
taxa <?= e($emprestimo['taxa_mensal']) ?>% a.m. · método <?= e($emprestimo['metodo']) ?> ·
parcelas atuais <?= (int) $emprestimo['parcelas'] ?> · parcela atual <?= e(money($emprestimo['valor_parcela'])) ?>.
</div>
<?php endif; ?>
<?php if ($emprestimos === []): ?><div class="alert alert-warning mt-3">Nenhum empréstimo elegível para renegociação.</div><?php endif; ?>
<div class="mt-4"><button class="btn btn-primary" <?= $emprestimos === [] ? 'disabled' : '' ?>>Registrar solicitação</button></div>
</form>
</div></div>
