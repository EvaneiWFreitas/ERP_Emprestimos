<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Relatórios</h2><div class="page-subtitle">Exportações reais em CSV (Excel) e PDF.</div></div></div>
<div class="card card-erp"><div class="card-body">
<form method="get" class="row g-2 align-items-end">
<div class="col-md-3"><label class="form-label">Relatório</label><select name="tipo" class="form-select"><?php foreach ($tipos as $k => $v): ?><option value="<?= $k ?>" <?= $tipo === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Início</label><input type="date" name="inicio" class="form-control" value="<?= e($inicio) ?>"></div>
<div class="col-md-3"><label class="form-label">Fim</label><input type="date" name="fim" class="form-control" value="<?= e($fim) ?>"></div>
<div class="col-auto"><button class="btn btn-outline-primary">Gerar</button></div>
<?php if (can('relatorios', 'exportar')): ?>
<div class="col-auto"><button formaction="<?= e(base_url('/relatorios/exportar')) ?>" name="formato" value="csv" class="btn btn-success">CSV</button></div>
<div class="col-auto"><button formaction="<?= e(base_url('/relatorios/exportar')) ?>" name="formato" value="pdf" class="btn btn-danger">PDF</button></div>
<?php endif; ?>
</form>
<div class="mt-4"><strong>Total do período:</strong> <?= e(money($total)) ?></div>
<div class="table-responsive mt-2"><table class="table table-hover table-erp datatable w-100"><thead><tr><?php foreach ($colunas as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($linhas as $linha): ?><tr><?php foreach ($linha as $valor): ?><td><?= e(is_float($valor) ? money($valor) : (string) $valor) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if ($linhas === []): ?><tr><td colspan="<?= count($colunas) ?>" class="text-muted text-center py-3">Nenhum dado no período.</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
