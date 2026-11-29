<?php
use App\Services\DocumentValidator;
$id = (int) $cliente['id'];
$pfOuPj = $cliente['tipo'] === 'PF' ? 'Pessoa física' : 'Pessoa jurídica';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title"><?= e($cliente['nome']) ?></h2><div class="page-subtitle"><?= e($pfOuPj) ?> · <?= e($cliente['codigo']) ?> · CPF/CNPJ <?= e(DocumentValidator::formatar($cliente['cpf_cnpj'])) ?></div></div>
    <div class="d-flex gap-2">
        <?php if (can('clientes', 'editar')): ?><a href="<?= e(base_url('/clientes/' . $id . '/editar')) ?>" class="btn btn-primary"><i class="bi bi-pencil"></i> Editar</a><?php endif; ?>
        <?php if (can('clientes', 'excluir')): ?><a href="<?= e(base_url('/clientes/' . $id . '/confirmar-exclusao')) ?>" class="btn btn-outline-danger"><i class="bi bi-trash"></i> Excluir</a><?php endif; ?>
        <a href="<?= e(base_url('/clientes')) ?>" class="btn btn-outline-secondary">Voltar</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-erp h-100"><div class="card-header">Dados cadastrais</div><div class="card-body">
            <p><strong>Status:</strong> <span class="badge bg-<?= $cliente['status'] === 'ativo' ? 'success' : 'secondary' ?>"><?= e($cliente['status']) ?></span></p>
            <p><strong>E-mail:</strong> <?= e($cliente['email'] ?: '-') ?></p>
            <p><strong>Telefone:</strong> <?= e($cliente['telefone'] ?: '-') ?> · <strong>WhatsApp:</strong> <?= e($cliente['whatsapp'] ?: '-') ?></p>
            <p><strong>Endereço:</strong> <?= e(trim(($cliente['endereco'] ?? '') . ', ' . ($cliente['numero'] ?? '') . ' ' . ($cliente['complemento'] ?? ''))) ?></p>
            <p><strong>Cidade/UF:</strong> <?= e(($cliente['cidade'] ?? '') . '/' . ($cliente['uf'] ?? '')) ?> · <strong>CEP:</strong> <?= e($cliente['cep'] ?: '-') ?></p>
            <?php foreach ($detalhes as $campo => $valor): ?>
                <?php if (in_array($campo, ['cliente_id', 'renda_mensal', 'faturamento_mensal', 'representante_cpf'], true)) continue; ?>
                <?php if (is_string($valor) && $valor !== ''): ?><p><strong><?= e(str_replace('_', ' ', $campo)) ?>:</strong> <?= e($valor) ?></p><?php endif; ?>
            <?php endforeach; ?>
            <?php if (isset($detalhes['renda_mensal'])): ?><p><strong>Renda mensal:</strong> <?= e(money($detalhes['renda_mensal'])) ?></p><?php endif; ?>
            <?php if (isset($detalhes['faturamento_mensal'])): ?><p><strong>Faturamento mensal:</strong> <?= e(money($detalhes['faturamento_mensal'])) ?></p><?php endif; ?>
            <p class="text-muted small">Consentimento LGPD: <?= (int) $cliente['consentimento_lgpd'] === 1 ? 'registrado em ' . e($cliente['consentimento_at']) : 'não registrado' ?></p>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card card-erp"><div class="card-header">Empréstimos do cliente</div><div class="card-body table-responsive">
            <table class="table table-sm table-erp"><thead><tr><th>Número</th><th>Valor</th><th>Status</th><th>Liberação</th></tr></thead><tbody>
            <?php foreach ($emprestimos as $emp): ?><tr><td><a href="<?= e(base_url('/emprestimos/' . $emp['id'])) ?>"><?= e($emp['numero']) ?></a></td><td><?= e(money($emp['valor_aprovado'])) ?></td><td><?= e($emp['status']) ?></td><td><?= e(data_br($emp['data_liberacao'])) ?></td></tr><?php endforeach; ?>
            <?php if ($emprestimos === []): ?><tr><td colspan="4" class="text-muted text-center py-3">Nenhum empréstimo.</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
        <div class="card card-erp mt-3"><div class="card-header">Últimos pagamentos</div><div class="card-body table-responsive">
            <table class="table table-sm table-erp"><thead><tr><th>Número</th><th>Data</th><th>Valor</th><th>Meio</th></tr></thead><tbody>
            <?php foreach ($pagamentos as $pag): ?><tr><td><?= e($pag['numero']) ?></td><td><?= e(data_br($pag['data_pagamento'])) ?></td><td><?= e(money($pag['valor'])) ?></td><td><?= e($pag['meio_pagamento']) ?></td></tr><?php endforeach; ?>
            <?php if ($pagamentos === []): ?><tr><td colspan="4" class="text-muted text-center py-3">Nenhum pagamento.</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
</div>
<div class="row g-3 mt-1">
    <div class="col-lg-7"><div class="card card-erp h-100"><div class="card-header">Documentos anexados</div><div class="card-body">
        <?php if (can('clientes', 'editar')): ?>
        <form method="post" enctype="multipart/form-data" action="<?= e(base_url('/clientes/' . $id . '/documentos')) ?>" class="row g-2 mb-3">
            <?= csrf_field() ?>
            <div class="col-md-4"><input class="form-control" name="tipo_documento" placeholder="Tipo (RG, CNH, contrato social...)" required></div>
            <div class="col-md-6"><input class="form-control" type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png" required></div>
            <div class="col-auto"><button class="btn btn-primary">Anexar</button></div>
        </form>
        <?php endif; ?>
        <table class="table table-sm table-erp"><thead><tr><th>Tipo</th><th>Arquivo</th><th>Data</th><th></th></tr></thead><tbody>
        <?php foreach ($documentos as $doc): ?><tr>
            <td><?= e($doc['tipo']) ?></td>
            <td><a href="<?= e(base_url('/documentos/' . $doc['id'] . '/baixar')) ?>" target="_blank"><?= e($doc['nome_original']) ?></a></td>
            <td><?= e(data_br($doc['created_at'])) ?></td>
            <td><?php if (can('clientes', 'editar')): ?><form method="post" action="<?= e(base_url('/documentos/' . $doc['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Remover documento?"><i class="bi bi-trash"></i></button></form><?php endif; ?></td>
        </tr><?php endforeach; ?>
        <?php if ($documentos === []): ?><tr><td colspan="4" class="text-muted text-center py-3">Nenhum documento anexado.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
    <div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Registros LGPD</div><div class="card-body">
        <table class="table table-sm"><thead><tr><th>Finalidade</th><th>Consentido</th><th>Data</th></tr></thead><tbody>
        <?php foreach ($consentimentos as $c): ?><tr><td><?= e($c['finalidade']) ?></td><td><?= (int) $c['consentido'] === 1 ? 'Sim' : 'Não' ?></td><td><?= e(data_br($c['created_at'])) ?></td></tr><?php endforeach; ?>
        <?php if ($consentimentos === []): ?><tr><td colspan="3" class="text-muted">Nenhum consentimento registrado.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
</div>
