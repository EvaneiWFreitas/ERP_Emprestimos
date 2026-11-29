<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($solicitacao['nome']) ?> · <?= e(DocumentValidator::formatar($solicitacao['cpf_cnpj'])) ?> · <?= e(money($solicitacao['valor_solicitado'])) ?></div></div>
    <div class="d-flex gap-2">
        <?php if (can('analise', 'editar') && $solicitacao['status'] === 'APROVADA'): ?><button type="button" class="btn btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#ajustarParcelas"><i class="bi bi-sliders me-1"></i>Ajustar parcelas e juros</button><?php endif; ?>
        <?php if (can('clientes', 'ver') && !empty($solicitacao['cliente_id'])): ?><a href="<?= e(base_url('/clientes/' . (int) $solicitacao['cliente_id'])) ?>" class="btn btn-outline-success"><i class="bi bi-person me-1"></i>Ver cliente</a><?php elseif (can('clientes', 'criar')): ?><a href="<?= e(base_url('/clientes/novo?solicitacao_id=' . (int) $solicitacao['id'])) ?>" class="btn btn-success"><i class="bi bi-person-plus me-1"></i>Importar para cliente</a><?php endif; ?>
        <?php if (can('solicitacoes', 'excluir')): ?><a href="<?= e(base_url('/solicitacoes/' . $solicitacao['id'] . '/confirmar-exclusao')) ?>" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Excluir</a><?php endif; ?>
        <a href="<?= e(base_url('/solicitacoes')) ?>" class="btn btn-outline-secondary">Voltar</a>
    </div>
</div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-erp h-100"><div class="card-header">Resumo</div><div class="card-body">
<p><strong>Status:</strong> <span class="badge bg-<?= $solicitacao['status'] === 'APROVADA' ? 'success' : ($solicitacao['status'] === 'REPROVADA' ? 'danger' : 'warning') ?>"><?= e($solicitacao['status']) ?></span></p>
<p><strong>Origem:</strong> <?= e($solicitacao['origem']) ?></p>
<p><strong>Produto:</strong> <?= e($produto['nome'] ?? '-') ?></p>
<p><strong>Criada em:</strong> <?= e(data_br($solicitacao['created_at'])) ?></p>
<p><strong>Finalidade:</strong> <?= e($solicitacao['finalidade'] ?: '-') ?></p>
<p><strong>Validação jurídica:</strong> <?= (int) ($produto['limite_legal_validado'] ?? 0) === 1 ? 'Concluída' : 'Pendente' ?></p>
<p><strong>Parcelas aprovadas:</strong> <?= e($analiseAprovada['prazo_aprovado'] ?? '-') ?></p>
<p><strong>Juros adicionais:</strong> <?= e(number_format((float) ($analiseAprovada['taxa_mensal_adicional'] ?? 0), 2, ',', '.')) ?>% a.m.</p>
<?php if (can('solicitacoes', 'editar')): ?>
<form method="post" action="<?= e(base_url('/solicitacoes/' . $solicitacao['id'] . '/status')) ?>" class="mt-3"><?= csrf_field() ?>
<select name="status" class="form-select form-select-sm mb-2"><?php foreach (['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'REPROVADA', 'APROVADA'] as $s): ?><option value="<?= $s ?>" <?= $solicitacao['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
<button class="btn btn-sm btn-outline-primary">Atualizar status</button></form>
<?php endif; ?>
</div></div></div>
<div class="col-lg-8">
<?php if (can('analise', 'editar') && $solicitacao['status'] === 'APROVADA'): ?>
<div class="collapse" id="ajustarParcelas"><div class="card card-erp mt-3"><div class="card-header">Ajustar parcelas e juros da análise aprovada</div><div class="card-body">
<form method="post" class="row g-2 align-items-end" action="<?= e(base_url('/solicitacoes/' . $solicitacao['id'] . '/ajustar-parcelas')) ?>"><?= csrf_field() ?>
<div class="col-md-3"><label class="form-label">Parcelas</label><input type="number" class="form-control" name="parcelas" min="<?= (int) ($produto['prazo_min'] ?? 1) ?>" max="<?= (int) ($produto['prazo_max'] ?? 360) ?>" value="<?= e($analiseAprovada['prazo_aprovado'] ?? ($produto['prazo_max'] ?? 12)) ?>"></div>
<div class="col-md-3"><label class="form-label">Juros adicionais (%)</label><input type="number" class="form-control" name="juros_adicionais" min="0" max="100" step="0.01" value="<?= e(number_format((float) ($analiseAprovada['taxa_mensal_adicional'] ?? 0), 2, '.', '')) ?>"></div>
<div class="col-auto"><button class="btn btn-warning">Salvar ajustes</button></div>
</form>
<div class="form-text mt-2">Os novos parâmetros serão aplicados ao próximo empréstimo gerado; contratos e parcelas já emitidos não são alterados.</div>
</div></div></div>
<?php endif; ?>
<div class="card card-erp"><div class="card-header">Simulação determinística</div><div class="card-body">
<form method="post" class="row g-2 align-items-end" action="<?= e(base_url('/solicitacoes/' . $solicitacao['id'])) ?>">
<?= csrf_field() ?>
<div class="col-md-4"><label class="form-label">Valor</label><input type="number" step="0.01" name="valor_simular" class="form-control" value="<?= e($simulacao['entrada']['valor'] ?? $solicitacao['valor_solicitado']) ?>"></div>
<div class="col-md-2"><label class="form-label">Parcelas</label><input type="number" name="parcelas" class="form-control" value="<?= e($simulacao['entrada']['parcelas'] ?? ($analiseAprovada['prazo_aprovado'] ?? ($produto['prazo_max'] ?? 12))) ?>"></div>
<div class="col-md-2"><label class="form-label">Método</label><select name="metodo" class="form-select"><?php foreach (['PRICE' => 'Price', 'SAC' => 'SAC', 'SIMPLES' => 'Simples'] as $k => $v): ?><option value="<?= $k ?>" <?= ($simulacao['entrada']['metodo'] ?? ($produto['metodo'] ?? 'PRICE')) === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label">Juros adicionais (%)</label><input type="number" min="0" max="100" step="0.01" name="juros_adicionais" class="form-control" title="Soma à taxa mensal do produto nesta simulação" value="<?= e($simulacao['entrada']['juros_adicionais'] ?? ($analiseAprovada['taxa_mensal_adicional'] ?? 0)) ?>"></div>
<div class="col-auto"><button class="btn btn-primary">Simular</button></div>
</form>
<?php if ($simulacao): ?>
<div class="mt-3"><div class="row"><div class="col-md-3"><strong>Taxa simulada:</strong> <?= e(number_format((float) ($simulacao['entrada']['taxa_mensal'] ?? 0), 2, ',', '.')) ?>% a.m.</div><div class="col-md-3"><strong>Parcela:</strong> <?= e(money($simulacao['parcela'])) ?></div><div class="col-md-3"><strong>Total:</strong> <?= e(money($simulacao['total'])) ?></div><div class="col-md-3"><strong>Juros:</strong> <?= e(money($simulacao['juros_total'])) ?></div></div>
<div class="table-responsive mt-2"><table class="table table-sm table-erp"><thead><tr><th>#</th><th>Vencimento</th><th>Principal</th><th>Juros</th><th>Parcela</th><th>Saldo</th></tr></thead><tbody>
<?php foreach ($simulacao['tabela'] as $p): ?><tr><td><?= $p['numero'] ?></td><td><?= e(data_br($p['vencimento'])) ?></td><td><?= e(money($p['principal'])) ?></td><td><?= e(money($p['juros'])) ?></td><td><?= e(money($p['valor'])) ?></td><td><?= e(money($p['saldo'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
</div></div>
<?php if (can('analise', 'criar') && !in_array($solicitacao['status'], ['APROVADA', 'REPROVADA'], true)): ?>
<div class="card card-erp mt-3"><div class="card-header">Registrar análise de crédito</div><div class="card-body">
<form method="post" action="<?= e(base_url('/solicitacoes/' . $solicitacao['id'] . '/analisar')) ?>">
<?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-3"><label class="form-label">Decisão *</label><select name="decisao" class="form-select"><option value="PENDENTE">Pendente</option><option value="DOCUMENTOS">Solicitar documentos</option><option value="APROVADA">Aprovar</option><option value="REPROVADA">Reprovar</option></select></div>
<div class="col-md-3"><label class="form-label">Risco</label><select name="risco" class="form-select"><option value="BAIXO">Baixo</option><option value="MEDIO" selected>Médio</option><option value="ALTO">Alto</option></select></div>
<div class="col-md-3"><label class="form-label">Capacidade de pagamento</label><input type="number" step="0.01" name="capacidade_pagamento" class="form-control" value="<?= e($solicitacao['renda_faturamento']) ?>"></div>
<div class="col-md-3"><label class="form-label">Comprometimento (0-1)</label><input type="number" step="0.0001" name="comprometimento_renda" class="form-control"></div>
<div class="col-md-4"><label class="form-label">Valor aprovado</label><input type="number" step="0.01" name="valor_aprovado" class="form-control" value="<?= e($solicitacao['valor_solicitado']) ?>"></div>
<div class="col-md-4"><label class="form-label">Prazo aprovado</label><input type="number" name="prazo_aprovado" class="form-control" value="<?= e($produto['prazo_max'] ?? 12) ?>"></div>
<div class="col-md-4"><label class="form-label">Histórico de operações</label><input class="form-control" name="historico_operacoes"></div>
<div class="col-12"><label class="form-label">Parecer</label><textarea name="parecer" class="form-control" rows="2"></textarea></div>
<div class="col-12"><label class="form-label">Justificativa *</label><textarea name="justificativa" class="form-control" rows="2" required></textarea></div>
</div>
<div class="mt-3"><button class="btn btn-primary">Salvar análise</button></div>
</form>
</div></div>
<?php endif; ?>
<div class="card card-erp mt-3"><div class="card-header">Empréstimos gerados</div><div class="card-body">
<table class="table table-sm"><thead><tr><th>Número</th><th>Valor</th><th>Juros</th><th>Parcelas</th><th>Status</th></tr></thead><tbody>
<?php foreach ($emprestimos as $e): ?><tr><td><a href="<?= e(base_url('/emprestimos/' . $e['id'])) ?>"><?= e($e['numero']) ?></a></td><td><?= e(money($e['valor_aprovado'])) ?></td><td><?= e(money($e['valor_juros'] ?? 0)) ?></td><td><?= (int) $e['parcelas'] ?></td><td><?= e($e['status']) ?></td></tr><?php endforeach; ?>
<?php if ($podeGerarEmprestimo && can('emprestimos', 'criar')): ?><tr><td colspan="5"><form method="post" action="<?= e(base_url('/solicitacoes/' . $solicitacao['id'] . '/converter')) ?>"><?= csrf_field() ?><button class="btn btn-success">Gerar empréstimo e parcelas</button></form></td></tr><?php endif; ?>
<?php if ($emprestimos === []): ?><tr><td colspan="5" class="text-muted">Nenhum empréstimo gerado.</td></tr><?php elseif (!$podeGerarEmprestimo): ?><tr><td colspan="5" class="text-muted">Empréstimo ativo já vinculado a esta solicitação.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
<div class="card card-erp mt-3"><div class="card-header">Histórico de análises</div><div class="card-body table-responsive">
<table class="table table-sm"><thead><tr><th>Data</th><th>Analista</th><th>Decisão</th><th>Risco</th><th>Valor aprovado</th><th>Justificativa</th></tr></thead><tbody>
<?php foreach ($analises as $a): ?><tr><td><?= e(data_br($a['created_at'])) ?></td><td><?= e($a['analista_nome'] ?? '-') ?></td><td><?= e($a['decisao']) ?></td><td><?= e($a['risco']) ?></td><td><?= e(money($a['valor_aprovado'] ?? 0)) ?></td><td><?= e($a['justificativa'] ?? '-') ?></td></tr><?php endforeach; ?>
<?php if ($analises === []): ?><tr><td colspan="6" class="text-muted">Nenhuma análise registrada.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
</div>
</div>
