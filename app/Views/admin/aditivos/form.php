<div class="d-flex justify-content-between align-items-center mb-3">
<div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">O registro gera auditoria e fica disponível na página do contrato.</div></div>
<a href="<?= e(base_url('/aditivos')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/aditivos/salvar')) ?>">
<?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Contrato *</label><select name="contrato_id" class="form-select" required>
<option value="">Selecione...</option>
<?php foreach ($contratos as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $contratoId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['numero']) ?> · <?= e($c['cliente_nome']) ?></option><?php endforeach; ?>
</select></div>
<div class="col-md-6"><label class="form-label">Validade</label><input type="date" name="validade" class="form-control"></div>
<div class="col-12"><label class="form-label">Descrição *</label><textarea name="descricao" class="form-control" rows="3" minlength="5" maxlength="2000" required placeholder="Ex.: prorrogação de prazo e ajuste de vencimento"></textarea></div>
<div class="col-12"><label class="form-label">Conteúdo do aditivo</label><textarea name="conteudo" class="form-control" rows="8" placeholder="Texto livre ou cláusulas do aditivo"></textarea></div>
</div>
<?php if (!$temColunaValidade): ?><div class="alert alert-warning mt-3 mb-0">A coluna <code>validade</code> ainda não existe em <code>aditivos</code>. A data informada será gravada junto ao conteúdo; execute o SQL de migração para passar a exibi-la em coluna própria.</div><?php endif; ?>
<div class="mt-4"><button class="btn btn-primary">Registrar aditivo</button></div>
</form>
</div></div>
