<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Análises de crédito</h2><div class="page-subtitle">Histórico de decisões com parecer, risco e autorização.</div></div><a href="<?= e(base_url('/solicitacoes')) ?>" class="btn btn-outline-secondary">Solicitações</a></div>
<div class="card card-erp"><div class="card-body"><div class="table-responsive"><table class="table table-hover table-erp datatable w-100">
<thead><tr><th>Protocolo</th><th>Cliente</th><th>Data</th><th>Analista</th><th>Decisão</th><th>Risco</th><th>Valor aprovado</th><th>Prazo</th><th>Justificativa</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr>
<td><a href="<?= e(base_url('/solicitacoes/' . $a['solicitacao_id'])) ?>"><?= e($a['protocolo']) ?></a></td>
<td><?= e($a['cliente_nome']) ?></td><td><?= e(data_br($a['created_at'])) ?></td><td><?= e($a['analista_nome'] ?? '-') ?></td>
<td><span class="badge bg-<?= $a['decisao'] === 'APROVADA' ? 'success' : ($a['decisao'] === 'REPROVADA' ? 'danger' : 'warning') ?>"><?= e($a['decisao']) ?></span></td>
<td><?= e($a['risco']) ?></td><td><?= e(money($a['valor_aprovado'] ?? 0)) ?></td><td><?= (int) ($a['prazo_aprovado'] ?? 0) ?></td><td><?= e($a['justificativa'] ?? '-') ?></td>
</tr><?php endforeach; ?>
<?php if ($rows === []): ?><tr><td colspan="9" class="text-muted text-center py-3">Nenhuma análise registrada.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
