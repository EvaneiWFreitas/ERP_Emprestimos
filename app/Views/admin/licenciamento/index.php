<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Licenciamento</h2><div class="page-subtitle">Emissão, assinatura digital, prazo de validade e histórico das licenças.</div></div></div>
<div class="row g-3">
<div class="col-lg-7"><div class="card card-erp"><div class="card-header d-flex justify-content-between align-items-center"><span>Licença atual</span><?php if (can('licenciamento', 'editar')): ?><a href="<?= e(base_url('/licenciamento/' . (int) ($licenca['id'] ?? 0) . '/editar')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Editar dados</a><?php endif; ?></div><div class="card-body">
<p><strong>Chave:</strong> <?= e($licenca['chave'] ?? '-') ?></p>
<p><strong>Proprietário:</strong> <?= e($licenca['proprietario'] ?? '-') ?> · <strong>Empresa:</strong> <?= e($licenca['empresa_licenciada'] ?? '-') ?></p>
<p><strong>Installation ID:</strong> <?= e($licenca['installation_id'] ?? '-') ?></p>
<p><strong>Status:</strong> <span class="badge bg-<?= ($licenca['status'] ?? '') === 'ATIVA' ? 'success' : 'danger' ?>"><?= e($licenca['status'] ?? '-') ?></span></p>
<p><strong>Ativação:</strong> <?= e(data_br($licenca['data_ativacao'] ?? '')) ?> · <strong>Vencimento:</strong> <?= e(data_br($licenca['data_vencimento'] ?? '')) ?></p>
<p><strong>Dias contratados:</strong> <?= (int) ($licenca['dias_contratados'] ?? 0) ?> · <strong>Assinatura:</strong> <?= strlen((string) ($licenca['assinatura'] ?? '')) ?> caracteres</p>
<details class="mb-3"><summary>Ver assinatura digital</summary><code class="small text-break"><?= e($licenca['assinatura'] ?? '-') ?></code></details>
<div class="alert <?= ($validacao['valida'] ?? false) ? 'alert-success' : 'alert-danger' ?>">Validação: <?= e($validacao['motivo'] ?? json_encode($validacao, JSON_UNESCAPED_UNICODE)) ?></div>
<?php if (can('licenciamento', 'editar')): ?>
<form method="post" action="<?= e(base_url('/licenciamento/acao')) ?>" class="row g-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($licenca['id'] ?? 0) ?>">
<div class="col-md-4"><select name="acao" class="form-select"><option value="prorrogar">Prorrogar</option><option value="renovar">Renovar</option><option value="suspender">Suspender</option><option value="reativar">Reativar</option></select></div>
<div class="col-md-3"><input type="number" name="dias" min="1" max="3650" class="form-control" placeholder="Dias" value="30"></div>
<div class="col-auto"><button class="btn btn-primary">Aplicar</button></div>
</form>
<?php endif; ?>
</div></div></div>
<div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Histórico da licença atual</div><div class="card-body table-responsive">
<table class="table table-sm"><thead><tr><th>Data</th><th>Ação</th><th>Usuário</th><th>Detalhes</th></tr></thead><tbody>
<?php foreach ($historico as $h): ?><tr><td><?= e(data_br($h['created_at'])) ?></td><td><?= e($h['acao']) ?></td><td><?= e($h['usuario_nome'] ?? '-') ?></td><td><?= e($h['detalhes'] ?? '-') ?></td></tr><?php endforeach; ?>
<?php if ($historico === []): ?><tr><td colspan="4" class="text-muted">Nenhuma alteração registrada.</td></tr><?php endif; ?>
</tbody></table>
</div></div></div>
</div>
<div class="card card-erp mt-3"><div class="card-header">Licenças cadastradas</div><div class="card-body table-responsive"><table class="table table-hover table-erp"><thead><tr><th>Chave</th><th>Empresa</th><th>Status</th><th>Vencimento</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($licencas as $item): ?><tr>
<td><?= e($item['chave']) ?></td><td><?= e($item['empresa_licenciada']) ?></td><td><span class="badge bg-<?= $item['status'] === 'ATIVA' ? 'success' : 'secondary' ?>"><?= e($item['status']) ?></span></td><td><?= e(data_br($item['data_vencimento'])) ?></td>
<td class="text-nowrap"><?php if (can('licenciamento', 'editar')): ?><a href="<?= e(base_url('/licenciamento/' . $item['id'] . '/editar')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a><?php endif; ?> <?php if (can('licenciamento', 'excluir')): ?><form method="post" action="<?= e(base_url('/licenciamento/' . $item['id'] . '/excluir')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir a licença <?= e($item['chave']) ?>?')"><i class="bi bi-trash"></i></button></form><?php endif; ?></td>
</tr><?php endforeach; ?>
<?php if ($licencas === []): ?><tr><td colspan="5" class="text-center text-muted py-3">Nenhuma licença cadastrada.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php if (can('licenciamento', 'criar')): ?>
<div class="card card-erp mt-3"><div class="card-header">Emitir nova licença</div><div class="card-body">
<form method="post" action="<?= e(base_url('/licenciamento/emitir')) ?>" class="row g-3"><?= csrf_field() ?>
<div class="col-md-4"><label class="form-label" for="novo_proprietario">Proprietário</label><input id="novo_proprietario" name="proprietario" class="form-control" value="<?= e($licenca['proprietario'] ?? 'Administrador Demonstracao') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="novo_empresa">Empresa licenciada</label><input id="novo_empresa" name="empresa_licenciada" class="form-control" value="<?= e($licenca['empresa_licenciada'] ?? 'Empresa Demonstracao LTDA') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="novo_cnpj">CNPJ</label><input id="novo_cnpj" name="cnpj" class="form-control" value="<?= e($licenca['cnpj'] ?? '') ?>" maxlength="20"></div>
<div class="col-md-4"><label class="form-label" for="novo_chave">Chave gerada</label><input id="novo_chave" name="chave" class="form-control" value="<?= e($novaChave) ?>" required></div>
<div class="col-md-4"><label class="form-label" for="novo_installation">Installation ID gerado</label><input id="novo_installation" name="installation_id" class="form-control" value="<?= e($novoInstallationId) ?>" required></div>
<div class="col-md-4"><label class="form-label" for="novo_email">E-mail de suporte</label><input id="novo_email" name="email_suporte" type="email" class="form-control" value="<?= e($licenca['email_suporte'] ?? 'suporte@exemplo.local') ?>"></div>
<div class="col-md-3"><label class="form-label" for="novo_ativacao">Ativação</label><input id="novo_ativacao" name="data_ativacao" type="datetime-local" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required></div>
<div class="col-md-3"><label class="form-label" for="novo_vencimento">Vencimento</label><input id="novo_vencimento" name="data_vencimento" type="datetime-local" class="form-control" value="<?= date('Y-m-d\TH:i', time() + 30 * 86400) ?>" required></div>
<div class="col-md-2"><label class="form-label" for="novo_dias">Dias contratados</label><input id="novo_dias" name="dias_contratados" type="number" class="form-control" min="1" max="3650" value="30" required></div>
<div class="col-md-2"><label class="form-label" for="novo_status">Status</label><select id="novo_status" name="status" class="form-select"><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $status === 'ATIVA' ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>Emitir licença</button><span class="small text-muted align-self-center">Chave e Installation ID são gerados automaticamente a cada carregamento.</span></div>
</form>
</div></div>
<?php endif; ?>
