<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Excluir solicitação de crédito</h2><div class="page-subtitle">Confirme os vínculos antes de remover definitivamente a solicitação.</div></div>
    <a href="<?= e(base_url('/solicitacoes/' . $solicitacao['id'])) ?>" class="btn btn-outline-secondary">Cancelar</a>
</div>
<div class="alert alert-danger">
    <h5 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>Confirmação de exclusão</h5>
    <p class="mb-2">Você está prestes a excluir a solicitação <strong><?= e($solicitacao['protocolo']) ?></strong> de <?= e($solicitacao['nome']) ?> (<?= e(DocumentValidator::formatar($solicitacao['cpf_cnpj'])) ?>).</p>
    <p class="mb-0">Esta ação não pode ser desfeita. As análises de crédito serão removidas e os registros financeiros preservados perderão o vínculo com esta solicitação.</p>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Dados da solicitação</div><div class="card-body">
        <p><strong>Status:</strong> <?= e($solicitacao['status']) ?></p>
        <p><strong>Origem:</strong> <?= e($solicitacao['origem']) ?></p>
        <p><strong>Produto:</strong> <?= e($solicitacao['produto_nome'] ?? '-') ?></p>
        <p><strong>Cliente:</strong> <?= e($solicitacao['cliente_codigo'] ?: '-') ?></p>
        <p class="mb-0"><strong>Valor solicitado:</strong> <?= e(money($solicitacao['valor_solicitado'])) ?></p>
    </div></div></div>
    <div class="col-lg-7"><div class="card card-erp h-100"><div class="card-header">Registros vinculados</div><div class="card-body">
        <h6 class="text-danger">Excluídos junto com a solicitação</h6>
        <ul class="list-group list-group-flush mb-3">
        <?php $temRemovido = false; ?>
        <?php foreach ($vinculos['removidos'] as $rotulo => $quantidade): ?>
            <?php if ($quantidade <= 0) continue; ?>
            <?php $temRemovido = true; ?>
            <li class="list-group-item d-flex justify-content-between"><span><?= e(ucfirst($rotulo)) ?></span><span class="badge bg-danger"><?= (int) $quantidade ?></span></li>
        <?php endforeach; ?>
        <?php if (!$temRemovido): ?><li class="list-group-item text-muted">Nenhum registro será excluído junto.</li><?php endif; ?>
        </ul>
        <h6 class="text-success">Preservados, mas sem vínculo com a solicitação</h6>
        <ul class="list-group list-group-flush">
        <?php $temPreservado = false; ?>
        <?php foreach ($vinculos['preservados'] as $rotulo => $quantidade): ?>
            <?php if ($quantidade <= 0) continue; ?>
            <?php $temPreservado = true; ?>
            <li class="list-group-item d-flex justify-content-between"><span><?= e(ucfirst($rotulo)) ?></span><span class="badge bg-success"><?= (int) $quantidade ?></span></li>
        <?php endforeach; ?>
        <?php if (!$temPreservado): ?><li class="list-group-item text-muted">Nenhum registro financeiro vinculado.</li><?php endif; ?>
        </ul>
        <p class="small text-muted mt-3 mb-0">Empréstimos, parcelas, contratos, pagamentos e auditorias são mantidos no histórico.</p>
    </div></div></div>
</div>
<div class="card card-erp mt-3"><div class="card-body">
    <form method="post" action="<?= e(base_url('/solicitacoes/' . $solicitacao['id'] . '/excluir')) ?>">
        <?= csrf_field() ?>
        <?php if (($vinculos['preservados']['emprestimos'] ?? 0) > 0): ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="confirmar_vinculo" name="confirmar_vinculo" value="1" required>
                <label class="form-check-label" for="confirmar_vinculo">Confirmo que os empréstimos existentes continuarão sem vínculo com esta solicitação.</label>
            </div>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-danger"><i class="bi bi-trash me-1"></i>Sim, excluir definitivamente</button>
            <a href="<?= e(base_url('/solicitacoes')) ?>" class="btn btn-outline-secondary">Não, voltar para a lista</a>
        </div>
    </form>
</div></div>
