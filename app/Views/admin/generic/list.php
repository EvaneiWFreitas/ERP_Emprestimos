<?php
/** @var array $def @var string $recurso @var array $rows @var string $search */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($def['titulo']) ?></h2><div class="page-subtitle">Cadastros e consultas atualizados em tempo real.</div></div>
    <?php if (empty($def['somenteLeitura']) && can($def['modulo'], 'criar')): ?>
        <a href="<?= e(base_url('/gerenciar/' . $recurso . '/novo')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo <?= e($def['singular']) ?></a>
    <?php endif; ?>
</div>
<div class="card card-erp anim-in">
    <div class="card-body">
        <form class="row g-2 mb-3" method="get">
            <div class="col-md-5"><input class="form-control" name="q" placeholder="Buscar..." value="<?= e($search) ?>"></div>
            <div class="col-auto"><button class="btn btn-outline-primary">Buscar</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover table-erp datatable align-middle w-100">
                <thead><tr>
                    <?php foreach ($def['colunas'] as $col): ?><th><?= e($def['campos'][$col]['label'] ?? $col) ?></th><?php endforeach; ?>
                    <th class="text-end">Ações</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($def['colunas'] as $col): ?>
                            <?php
                            $value = $row[$col] ?? '';
                            $type = $def['campos'][$col]['tipo'] ?? 'text';
                            if ($type === 'checkbox') $value = (int) $value === 1 ? 'Sim' : 'Não';
                            if ($type === 'select' && isset($def['campos'][$col]['opcoes'][$value])) $value = $def['campos'][$col]['opcoes'][$value];
                            if ($type === 'decimal' && is_numeric($value)) $value = money($value);
                            if ($col === 'taxa_mensal' && is_numeric($value)) $value = number_format((float) $value, 2, ',', '.') . '%';
                            if (str_contains($col, '_at') && $value) $value = data_br($value);
                            if ($type === 'image' && $value) $value = '<img src="' . e(asset($value)) . '" height="34" alt="imagem">';
                            else $value = e($value);
                            ?>
                            <td><?= $value ?></td>
                        <?php endforeach; ?>
                        <td class="text-end text-nowrap">
                            <?php if (empty($def['somenteLeitura'])): ?>
                                <?php if (can($def['modulo'], 'editar')): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/gerenciar/' . $recurso . '/' . $row['id'] . '/editar')) ?>" title="Editar"><i class="bi bi-pencil"></i> Editar</a>
                                <?php endif; ?>
                                <?php if (can($def['modulo'], 'excluir')): ?>
                                    <form method="post" class="d-inline" action="<?= e(base_url('/gerenciar/' . $recurso . '/' . $row['id'] . '/excluir')) ?>">
                                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Excluir este registro?" title="Excluir"><i class="bi bi-trash"></i> Excluir</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if (!empty($def['podeExcluir']) && can($def['modulo'], 'excluir')): ?>
                                    <form method="post" class="d-inline" action="<?= e(base_url('/gerenciar/' . $recurso . '/' . $row['id'] . '/excluir')) ?>">
                                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Excluir esta mensagem?" title="Excluir"><i class="bi bi-trash"></i> Excluir</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Somente leitura</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
