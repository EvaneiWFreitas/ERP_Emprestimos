<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Excluir empréstimo</h2><div class="page-subtitle">Confirme os vínculos antes de remover definitivamente a operação.</div></div>
    <a href="<?= e(base_url('/emprestimos/' . $emprestimo['id'])) ?>" class="btn btn-outline-secondary">Cancelar</a>
</div>
<?php $bloqueado = ($vinculos['pagamentos'] ?? 0) > 0 || ($vinculos['contratos'] ?? 0) > 0 || ($vinculos['renegociacoes'] ?? 0) > 0; ?>
<div class="alert alert-danger">
    <h5 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>Confirmação de exclusão</h5>
    <p class="mb-2">Você está prestes a excluir o empréstimo <strong><?= e($emprestimo['numero']) ?></strong> de <?= e($emprestimo['cliente_nome']) ?> (<?= e($emprestimo['cliente_codigo']) ?>).</p>
    <p class="mb-0">Esta ação não pode ser desfeita. As parcelas serão excluídas junto com a operação.</p>
</div>
<?php if ($bloqueado): ?>
<div class="alert alert-warning"><strong>Exclusão indisponível.</strong> Este empréstimo possui pagamentos, contratos ou renegociações vinculadas. Cancele a operação ou regularize esses vínculos antes de excluir.</div>
<?php endif; ?>
<div class="row g-3">
    <div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Dados da operação</div><div class="card-body">
        <p><strong>Status:</strong> <?= e($emprestimo['status']) ?></p>
        <p><strong>Produto:</strong> <?= e($emprestimo['produto_nome'] ?? '-') ?></p>
        <p><strong>Cliente:</strong> <?= e($emprestimo['cliente_nome']) ?> · <?= e($emprestimo['cliente_codigo']) ?></p>
        <p><strong>Valor aprovado:</strong> <?= e(money($emprestimo['valor_aprovado'])) ?></p>
        <p class="mb-0"><strong>Total a pagar:</strong> <?= e(money($emprestimo['total_a_pagar'])) ?></p>
    </div></div></div>
    <div class="col-lg-7"><div class="card card-erp h-100"><div class="card-header">Registros vinculados</div><div class="card-body">
        <h6 class="text-danger">Excluídos junto com o empréstimo</h6>
        <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between"><span>Parcelas</span><span class="badge bg-danger"><?= (int) ($vinculos['parcelas'] ?? 0) ?></span></li>
        </ul>
        <h6 class="text-warning mt-3">Vínculos que impedem a exclusão</h6>
        <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between"><span>Pagamentos</span><span class="badge bg-<?= ($vinculos['pagamentos'] ?? 0) > 0 ? 'warning' : 'secondary' ?>"><?= (int) ($vinculos['pagamentos'] ?? 0) ?></span></li>
            <li class="list-group-item d-flex justify-content-between"><span>Contratos</span><span class="badge bg-<?= ($vinculos['contratos'] ?? 0) > 0 ? 'warning' : 'secondary' ?>"><?= (int) ($vinculos['contratos'] ?? 0) ?></span></li>
            <li class="list-group-item d-flex justify-content-between"><span>Renegociações</span><span class="badge bg-<?= ($vinculos['renegociacoes'] ?? 0) > 0 ? 'warning' : 'secondary' ?>"><?= (int) ($vinculos['renegociacoes'] ?? 0) ?></span></li>
        </ul>
    </div></div></div>
</div>
<?php if (!$bloqueado): ?>
<div class="card card-erp mt-3"><div class="card-body">
    <form method="post" action="<?= e(base_url('/emprestimos/' . $emprestimo['id'] . '/excluir')) ?>">
        <?= csrf_field() ?>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="confirmar_parcelas" name="confirmar_parcelas" value="1" required>
            <label class="form-check-label" for="confirmar_parcelas">Confirmo que as parcelas deste empréstimo serão excluídas.</label>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-danger"><i class="bi bi-trash me-1"></i>Sim, excluir definitivamente</button>
            <a href="<?= e(base_url('/emprestimos')) ?>" class="btn btn-outline-secondary">Não, voltar para a lista</a>
        </div>
    </form>
</div></div>
<?php else: ?>
<div class="d-flex gap-2 mt-3"><a href="<?= e(base_url('/emprestimos/' . $emprestimo['id'])) ?>" class="btn btn-outline-secondary">Voltar para o empréstimo</a><a href="<?= e(base_url('/emprestimos')) ?>" class="btn btn-outline-secondary">Voltar para a lista</a></div>
<?php endif; ?>
