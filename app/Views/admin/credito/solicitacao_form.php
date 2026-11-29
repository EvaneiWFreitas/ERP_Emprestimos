<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Só é possível registrar solicitações de produtos com validação jurídica ativa.</div></div>
    <a href="<?= e(base_url('/solicitacoes')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/solicitacoes/salvar')) ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Cliente *</label><select class="form-select" name="cliente_id" required>
            <option value="">Selecione...</option>
            <?php foreach ($clientes as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $clienteId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?> (<?= e(DocumentValidator::formatar($c['cpf_cnpj'])) ?>)</option><?php endforeach; ?>
        </select></div>
        <div class="col-md-6"><label class="form-label">Produto *</label><select class="form-select" name="produto_id" required>
            <option value="">Selecione...</option>
            <?php foreach ($produtos as $p): ?><option value="<?= $p['id'] ?>" <?= (int) ($p['limite_legal_validado'] ?? 0) !== 1 ? 'disabled' : '' ?>><?= e($p['nome']) ?> <?= (int) ($p['limite_legal_validado'] ?? 0) === 1 ? '(validado)' : '(sem validação jurídica)' ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-4"><label class="form-label">Valor solicitado *</label><input type="number" step="0.01" class="form-control" name="valor_solicitado" required></div>
        <div class="col-md-4"><label class="form-label">Renda/faturamento informado</label><input type="number" step="0.01" class="form-control" name="renda_faturamento"></div>
        <div class="col-md-4"><label class="form-label">Finalidade</label><input class="form-control" name="finalidade" maxlength="255"></div>
        <div class="col-12"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes" rows="2"></textarea></div>
    </div>
    <?php if ($produtos === []): ?><div class="alert alert-warning mt-3">Nenhum produto com validação jurídica disponível. Cadastre e valide um produto primeiro.</div><?php endif; ?>
    <div class="mt-4"><button class="btn btn-primary" <?= $produtos === [] ? 'disabled' : '' ?>>Registrar solicitação</button></div>
</form>
</div></div>
