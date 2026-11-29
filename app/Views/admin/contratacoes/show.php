<?php use App\Services\DocumentValidator; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Enviada em <?= e(data_br($row['created_at'])) ?> · origem site público</div></div>
    <div class="d-flex gap-2">
        <?php if (can('clientes', 'ver') && !empty($row['cliente_id'])): ?><a href="<?= e(base_url('/clientes/' . (int) $row['cliente_id'])) ?>" class="btn btn-outline-success"><i class="bi bi-person me-1"></i>Ver cliente</a><?php elseif (can('clientes', 'criar')): ?><a href="<?= e(base_url('/clientes/novo?solicitacao_id=' . (int) $row['id'])) ?>" class="btn btn-success"><i class="bi bi-person-plus me-1"></i>Importar para cliente</a><?php endif; ?>
        <?php if (can('solicitacoes', 'editar')): ?><a href="<?= e(base_url('/contratacoes-online/' . $row['id'] . '/editar')) ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Editar</a><?php endif; ?>
        <a href="<?= e(base_url('/contratacoes-online')) ?>" class="btn btn-outline-secondary">Voltar</a>
    </div>
</div>
<div class="row g-3">
<div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Resumo da solicitação</div><div class="card-body">
<p><strong>Protocolo:</strong> <?= e($row['protocolo']) ?></p>
<p><strong>Status:</strong> <span class="badge bg-<?= $row['status'] === 'APROVADA' ? 'success' : ($row['status'] === 'REPROVADA' ? 'danger' : 'warning') ?>"><?= e($row['status']) ?></span></p>
<p><strong>Solicitante:</strong> <?= e($row['nome']) ?></p>
<p><strong>Documento:</strong> <?= e(DocumentValidator::formatar($row['cpf_cnpj'])) ?></p>
<p><strong>E-mail:</strong> <?= e($row['email']) ?></p>
<p><strong>Telefone:</strong> <?= e($row['telefone'] ?: '-') ?></p>
<p><strong>Tipo:</strong> <?= e($row['tipo_cliente']) ?></p>
<p><strong>Produto:</strong> <?= e($row['produto_nome'] ?? '-') ?></p>
<p><strong>Valor solicitado:</strong> <?= e(money($row['valor_solicitado'])) ?></p>
<p><strong>Renda/faturamento:</strong> <?= e(money($row['renda_faturamento'])) ?></p>
<p><strong>Finalidade:</strong> <?= e($row['finalidade'] ?: '-') ?></p>
<p class="mb-0"><strong>Atualizada em:</strong> <?= e(data_br($row['updated_at'] ?? $row['created_at'])) ?></p>
</div></div></div>
<div class="col-lg-7">
<div class="card card-erp"><div class="card-header">Mensagem enviada</div><div class="card-body"><pre class="mb-0 text-wrap" style="font-family:inherit"><?= e($row['observacoes'] ?: 'Nenhuma mensagem registrada.') ?></pre></div></div>
<?php if (can('solicitacoes', 'excluir')): ?><div class="card card-erp mt-3 border-danger"><div class="card-body d-flex justify-content-between align-items-center"><span class="small text-muted">Remover esta mensagem do painel.</span><form method="post" action="<?= e(base_url('/contratacoes-online/' . $row['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir esta contratação online?')"><i class="bi bi-trash me-1"></i>Excluir</button></form></div></div><?php endif; ?>
</div>
</div>
