<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Mensagem registrada na auditoria; e-mail enviado apenas se o cliente tiver endereço válido.</div></div><a href="<?= e(base_url('/cobrancas')) ?>" class="btn btn-outline-secondary">Voltar</a></div>
<div class="card card-erp"><div class="card-body">
<p><strong>Cliente:</strong> <?= e($parcela['cliente_nome']) ?> · <strong>Empréstimo:</strong> <?= e($parcela['emprestimo_numero']) ?> · <strong>Parcela:</strong> #<?= (int) $parcela['numero'] ?></p>
<div class="alert <?= $encargos['aplicavel'] ? 'alert-warning' : 'alert-info' ?>">
<strong>Memória de cálculo:</strong> <?= e($encargos['memoria']) ?><br>
Juros: <?= e(money($encargos['juros'])) ?> · Multa: <?= e(money($encargos['multa'])) ?> · Total: <?= e(money($encargos['total'])) ?>
</div>
<form method="post" action="<?= e(base_url('/cobrancas/salvar')) ?>"><?= csrf_field() ?><input type="hidden" name="parcela_id" value="<?= (int) $parcela['id'] ?>">
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Meio *</label><select name="meio" class="form-select"><option value="INTERNO">Contato interno</option><option value="EMAIL">E-mail</option><option value="WHATSAPP">WhatsApp</option><option value="TELEFONE">Telefone</option></select></div>
<div class="col-md-4"><label class="form-label">Assunto</label><input name="assunto" class="form-control" value="Cobrança de parcela em atraso" maxlength="180"></div>
<div class="col-md-4"><label class="form-label">Promessa de pagamento</label><input type="date" name="promessa_data" class="form-control"></div>
<div class="col-12"><label class="form-label">Mensagem *</label><textarea name="mensagem" class="form-control" rows="4" required minlength="10">Prezado(a) <?= e($parcela['cliente_nome']) ?>, verificamos atraso na parcela #<?= (int) $parcela['numero'] ?> do contrato <?= e($parcela['emprestimo_numero']) ?>, vencida em <?= e(data_br($parcela['vencimento'])) ?>. Favor regularizar ou entrar em contato.</textarea></div>
</div>
<div class="mt-4"><button class="btn btn-primary">Registrar cobrança</button></div>
</form>
</div></div>
