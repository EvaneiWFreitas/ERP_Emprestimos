<?php
/** @var array $def @var string $recurso @var array $row @var array $options */
$id = (int) ($row['id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Preencha os campos e salve para persistir no banco de dados.</div></div>
    <a href="<?= e(base_url('/gerenciar/' . $recurso)) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>
<div class="card card-erp anim-in">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" action="<?= e(base_url('/gerenciar/' . $recurso . '/salvar')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="row g-3">
                <?php foreach ($def['campos'] as $field => $config): ?>
                    <?php
                    $type = $config['tipo'] ?? 'text';
                    $label = $config['label'] ?? $field;
                    $value = old($field, $row[$field] ?? '');
                    $width = in_array($type, ['textarea', 'image'], true) ? 'col-12' : 'col-md-6';
                    ?>
                    <div class="<?= $width ?>">
                        <label class="form-label" for="campo_<?= e($field) ?>"><?= e($label) ?> <?= !empty($config['required']) ? '<span class="text-danger">*</span>' : '' ?></label>
                        <?php if ($type === 'textarea'): ?>
                            <textarea class="form-control" id="campo_<?= e($field) ?>" name="<?= e($field) ?>" rows="<?= (int) ($config['rows'] ?? 4) ?>"><?= e($value) ?></textarea>
                        <?php elseif ($type === 'select'): ?>
                            <select class="form-select" id="campo_<?= e($field) ?>" name="<?= e($field) ?>">
                                <option value="">—</option>
                                <?php foreach ($options[$field] ?? [] as $optValue => $optLabel): ?>
                                    <option value="<?= e($optValue) ?>" <?= (string) $value === (string) $optValue ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($type === 'checkbox'): ?>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="campo_<?= e($field) ?>" name="<?= e($field) ?>" value="1" <?= (int) $value === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="campo_<?= e($field) ?>">Ativado</label>
                            </div>
                        <?php elseif ($type === 'image'): ?>
                            <?php if (!empty($row[$field])): ?><div class="mb-2"><img src="<?= e(asset($row[$field])) ?>" alt="Atual" class="img-thumbnail" style="max-height:90px"></div><?php endif; ?>
                            <input class="form-control" type="file" accept="image/jpeg,image/png,image/webp" id="campo_<?= e($field) ?>" name="<?= e($field) ?>">
                        <?php elseif ($type === 'date'): ?>
                            <input class="form-control" type="date" id="campo_<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($value) ?>">
                        <?php elseif ($type === 'datetime-local'): ?>
                            <input class="form-control" type="datetime-local" id="campo_<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e(str_replace(' ', 'T', (string) $value)) ?>">
                        <?php elseif ($type === 'number' || $type === 'decimal'): ?>
                            <input class="form-control" type="number" step="<?= $type === 'decimal' ? '0.00001' : '1' ?>" id="campo_<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($value) ?>">
                        <?php else: ?>
                            <input class="form-control" type="<?= $type === 'password' ? 'password' : 'text' ?>" id="campo_<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($value) ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Salvar</button>
                <a href="<?= e(base_url('/gerenciar/' . $recurso)) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
