<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Excluir cliente</h2><div class="page-subtitle">Confirme os dados antes de remover definitivamente o cadastro e seus vínculos.</div></div>
    <a href="<?= e(base_url('/clientes/' . $cliente['id'])) ?>" class="btn btn-outline-secondary">Cancelar</a>
</div>
<div class="alert alert-danger">
    <h5 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i>Confirmação de exclusão</h5>
    <p class="mb-2">Você está prestes a excluir o cliente <strong><?= e($cliente['nome']) ?></strong> (<?= e($cliente['codigo']) ?>, CPF/CNPJ <?= e(DocumentValidator::formatar($cliente['cpf_cnpj'])) ?>).</p>
    <p class="mb-0">Esta ação não pode ser desfeita. Deseja realmente excluir este cliente?</p>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Dados do cliente</div><div class="card-body">
        <p><strong>Nome:</strong> <?= e($cliente['nome']) ?></p>
        <p><strong>Tipo:</strong> <?= e($cliente['tipo']) ?> · <strong>Status:</strong> <?= e($cliente['status']) ?></p>
        <p><strong>E-mail:</strong> <?= e($cliente['email'] ?: '-') ?> · <strong>Telefone:</strong> <?= e($cliente['telefone'] ?: '-') ?></p>
        <p class="mb-0"><strong>Cidade/UF:</strong> <?= e(($cliente['cidade'] ?? '') . '/' . ($cliente['uf'] ?? '')) ?></p>
    </div></div></div>
    <div class="col-lg-7"><div class="card card-erp h-100"><div class="card-header">Registros vinculados que serão excluídos</div><div class="card-body">
        <?php $temVinculo = false; ?>
        <ul class="list-group list-group-flush">
        <?php foreach ($vinculos as $rotulo => $quantidade): ?>
            <?php if ($quantidade <= 0) continue; ?>
            <?php $temVinculo = true; ?>
            <li class="list-group-item d-flex justify-content-between"><span><?= e(ucfirst($rotulo)) ?></span><span class="badge bg-danger"><?= (int) $quantidade ?></span></li>
        <?php endforeach; ?>
        <?php if (!$temVinculo): ?><li class="list-group-item text-muted">Nenhum outro registro vinculado encontrado.</li><?php endif; ?>
        </ul>
        <p class="small text-muted mt-3 mb-0">Movimentações financeiras com pagamentos deste cliente serão mantidas no histórico, porém sem vínculo. Registros de auditoria também são preservados.</p>
    </div></div></div>
</div>
<div class="card card-erp mt-3"><div class="card-body d-flex flex-wrap gap-2 align-items-center">
    <form method="post" action="<?= e(base_url('/clientes/' . $cliente['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-danger"><i class="bi bi-trash me-1"></i>Sim, excluir definitivamente</button></form>
    <a href="<?= e(base_url('/clientes')) ?>" class="btn btn-outline-secondary">Não, voltar para a lista</a>
</div></div>
