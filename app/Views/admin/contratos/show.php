<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle"><?= e($contrato['cliente_nome']) ?> · <?= e($contrato['emprestimo_numero']) ?></div></div><div class="d-flex gap-2"><a href="<?= e(base_url('/contratos')) ?>" class="btn btn-outline-secondary">Voltar</a><?php if (can('contratos', 'editar')): ?><a href="<?= e(base_url('/aditivos/novo?contrato_id=' . $contrato['id'])) ?>" class="btn btn-primary">Novo aditivo</a><?php endif; ?><?php if (can('contratos', 'exportar')): ?><a href="<?= e(base_url('/contratos/' . $contrato['id'] . '/pdf')) ?>" class="btn btn-outline-danger">Baixar PDF</a><?php endif; ?></div></div>
<div class="card card-erp"><div class="card-body">
<p><strong>Status:</strong> <?= e($contrato['status']) ?> · <strong>Valor total:</strong> <?= e(money($contrato['valor_total'])) ?></p>
<div class="border p-3 bg-white"><?= $contrato['conteudo_html'] ?></div>
<?php if (can('contratos', 'editar') && $contrato['status'] !== 'ASSINADO'): ?>
<form method="post" action="<?= e(base_url('/contratos/' . $contrato['id'] . '/assinar')) ?>" class="mt-3"><?= csrf_field() ?>
<label class="form-label">Assinatura eletrônica (digite o nome completo do signatário)</label>
<input name="nome_assinatura" class="form-control mb-2" required minlength="3" maxlength="120">
<button class="btn btn-success">Assinar contrato</button></form>
<?php elseif ($contrato['status'] === 'ASSINADO'): ?>
<div class="alert alert-success mt-3">Assinado em <?= e(data_br($contrato['assinado_em'])) ?>. Hash do signatário: <code><?= e($contrato['assinatura_cliente']) ?></code></div>
<?php endif; ?>
</div></div>
<div class="card card-erp mt-3"><div class="card-header d-flex justify-content-between align-items-center"><span>Aditivos</span><?php if (can('contratos', 'editar')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/aditivos?contrato_id=' . $contrato['id'])) ?>">Ver todos</a><?php endif; ?></div><div class="card-body table-responsive">
<?php $temValidade = array_key_exists('validade', $aditivos[0] ?? []); ?>
<table class="table table-sm table-erp"><thead><tr><th>Data</th><?php if ($temValidade): ?><th>Validade</th><?php endif; ?><th>Descrição</th><th>Conteúdo</th></tr></thead><tbody>
<?php foreach ($aditivos as $a): ?><tr>
<td><?= e(data_br($a['created_at'])) ?></td>
<?php if ($temValidade): ?><td><?= e(data_br($a['validade'] ?? null)) ?></td><?php endif; ?>
<td><?= e($a['descricao']) ?></td>
<td><?php if (!empty($a['conteudo'])): ?><details><summary class="small">Ver texto</summary><pre class="small mt-2 mb-0 text-wrap"><?= e($a['conteudo']) ?></pre></details><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
</tr><?php endforeach; ?>
<?php if ($aditivos === []): ?><tr><td colspan="<?= $temValidade ? 4 : 3 ?>" class="text-muted">Nenhum aditivo registrado.</td></tr><?php endif; ?>
</tbody></table>
</div></div>
