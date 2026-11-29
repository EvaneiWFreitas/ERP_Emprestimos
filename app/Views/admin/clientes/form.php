<?php
$id = (int) ($cliente['id'] ?? 0);
$tipo = old('tipo', $cliente['tipo'] ?? 'PF');
$solicitacaoId = (int) old('solicitacao_id', $solicitacaoId ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($titulo) ?></h2><div class="page-subtitle">Validação de CPF/CNPJ no servidor antes de salvar.</div></div>
    <a href="<?= e(base_url('/clientes')) ?>" class="btn btn-outline-secondary">Voltar</a>
</div>
<div class="card card-erp"><div class="card-body">
<form method="post" action="<?= e(base_url('/clientes/salvar')) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <?php if ($solicitacaoId > 0): ?><input type="hidden" name="solicitacao_id" value="<?= $solicitacaoId ?>"><div class="alert alert-info">Dados importados da solicitação. Confira antes de salvar; o cliente será vinculado a ela.</div><?php endif; ?>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Tipo *</label><select class="form-select" name="tipo" id="tipoCliente" required><option value="PF" <?= $tipo === 'PF' ? 'selected' : '' ?>>Pessoa física</option><option value="PJ" <?= $tipo === 'PJ' ? 'selected' : '' ?>>Pessoa jurídica</option></select></div>
        <div class="col-md-5"><label class="form-label" id="labelNome">Nome completo *</label><input class="form-control" name="nome" value="<?= e(old('nome', $cliente['nome'] ?? '')) ?>" required></div>
        <div class="col-md-4"><label class="form-label" id="labelDocumento">CPF *</label><input class="form-control" name="cpf_cnpj" value="<?= e(old('cpf_cnpj', $cliente['cpf_cnpj'] ?? '')) ?>" required></div>
    </div>
    <div id="camposPF" class="row g-3 mt-1">
        <div class="col-md-3"><label class="form-label">RG</label><input class="form-control" name="rg" value="<?= e(old('rg', $pf['rg'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Nascimento</label><input type="date" class="form-control" name="nascimento" value="<?= e(old('nascimento', $pf['nascimento'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Estado civil</label><input class="form-control" name="estado_civil" value="<?= e(old('estado_civil', $pf['estado_civil'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Profissão</label><input class="form-control" name="profissao" value="<?= e(old('profissao', $pf['profissao'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Renda mensal</label><input type="number" step="0.01" class="form-control" name="renda_mensal" value="<?= e(old('renda_mensal', $pf['renda_mensal'] ?? 0)) ?>"></div>
    </div>
    <div id="camposPJ" class="row g-3 mt-1">
        <div class="col-md-4"><label class="form-label">Razão social *</label><input class="form-control" name="razao_social" value="<?= e(old('razao_social', $pj['razao_social'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Nome fantasia</label><input class="form-control" name="nome_fantasia" value="<?= e(old('nome_fantasia', $pj['nome_fantasia'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Inscrição estadual</label><input class="form-control" name="inscricao_estadual" value="<?= e(old('inscricao_estadual', $pj['inscricao_estadual'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Abertura</label><input type="date" class="form-control" name="abertura" value="<?= e(old('abertura', $pj['abertura'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Atividade econômica</label><input class="form-control" name="atividade_economica" value="<?= e(old('atividade_economica', $pj['atividade_economica'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Faturamento mensal</label><input type="number" step="0.01" class="form-control" name="faturamento_mensal" value="<?= e(old('faturamento_mensal', $pj['faturamento_mensal'] ?? 0)) ?>"></div>
        <div class="col-md-3"><label class="form-label">Representante legal</label><input class="form-control" name="representante_nome" value="<?= e(old('representante_nome', $pj['representante_nome'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">CPF do representante</label><input class="form-control" name="representante_cpf" value="<?= e(old('representante_cpf', $pj['representante_cpf'] ?? '')) ?>"></div>
    </div>
    <h5 class="mt-4">Contato e endereço</h5>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Telefone</label><input class="form-control" name="telefone" value="<?= e(old('telefone', $cliente['telefone'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">WhatsApp</label><input class="form-control" name="whatsapp" value="<?= e(old('whatsapp', $cliente['whatsapp'] ?? '')) ?>"></div>
        <div class="col-md-6"><label class="form-label">E-mail</label><input type="email" class="form-control" name="email" value="<?= e(old('email', $cliente['email'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">CEP</label><input class="form-control" name="cep" value="<?= e(old('cep', $cliente['cep'] ?? '')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Endereço</label><input class="form-control" name="endereco" value="<?= e(old('endereco', $cliente['endereco'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Número</label><input class="form-control" name="numero" value="<?= e(old('numero', $cliente['numero'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Complemento</label><input class="form-control" name="complemento" value="<?= e(old('complemento', $cliente['complemento'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Bairro</label><input class="form-control" name="bairro" value="<?= e(old('bairro', $cliente['bairro'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Cidade</label><input class="form-control" name="cidade" value="<?= e(old('cidade', $cliente['cidade'] ?? '')) ?>"></div>
        <div class="col-md-2"><label class="form-label">UF</label><input class="form-control" name="uf" maxlength="2" value="<?= e(old('uf', $cliente['uf'] ?? '')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="ativo" <?= ($cliente['status'] ?? 'ativo') === 'ativo' ? 'selected' : '' ?>>Ativo</option><option value="inativo" <?= ($cliente['status'] ?? '') === 'inativo' ? 'selected' : '' ?>>Inativo</option><option value="bloqueado" <?= ($cliente['status'] ?? '') === 'bloqueado' ? 'selected' : '' ?>>Bloqueado</option></select></div>
        <div class="col-12"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes" rows="2"><?= e(old('observacoes', $cliente['observacoes'] ?? '')) ?></textarea></div>
    </div>
    <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="consentimento_lgpd" id="consentimento" value="1" <?= (int) ($cliente['consentimento_lgpd'] ?? 0) === 1 ? 'checked' : '' ?>><label class="form-check-label" for="consentimento">Consentimento LGPD para tratamento dos dados (cadastro, análise e gestão contratual)</label></div>
    <div class="mt-4"><button class="btn btn-primary">Salvar cliente</button></div>
</form>
</div></div>
<script>
function toggleTipo() {
    const pj = document.getElementById('tipoCliente').value === 'PJ';
    document.getElementById('camposPF').style.display = pj ? 'none' : '';
    document.getElementById('camposPJ').style.display = pj ? '' : 'none';
    document.getElementById('labelNome').textContent = pj ? 'Razão social *' : 'Nome completo *';
    document.getElementById('labelDocumento').textContent = pj ? 'CNPJ *' : 'CPF *';
}
document.getElementById('tipoCliente').addEventListener('change', toggleTipo);
toggleTipo();
</script>
