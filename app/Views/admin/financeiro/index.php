<?php
/** @var array $contas @var array $caixas @var array $movimentacoes @var array $contasPagar */
/** @var array $despesas @var array $encargos @var float $entradasMes @var float $saidasMes */
/** @var float $aPagarPendente @var float $aPagarVencido @var float $encargosMes */
/** @var float $saldoContas @var float $saldoCaixas @var float $saldoTotal */

$origemRadios = static function (string $prefix, array $contas, array $caixas): void {
    if ($contas === [] && $caixas === []) {
        echo '<p class="text-muted small mb-2">Cadastre contas ou caixas em Gerenciar para definir a origem.</p>';
        return;
    }
    echo '<div class="border rounded p-2" style="max-height:180px;overflow:auto">';
    $first = true;
    foreach ($contas as $conta) {
        $id = $prefix . '-conta-' . (int) $conta['id'];
        echo '<div class="form-check">';
        echo '<input class="form-check-input" type="radio" name="origem" id="' . e($id) . '" value="conta:' . (int) $conta['id'] . '"' . ($first ? ' checked' : '') . ' required>';
        echo '<label class="form-check-label small" for="' . e($id) . '">Conta: ' . e($conta['banco'])
            . ' <span class="text-muted">' . e(money($conta['saldo'])) . '</span></label>';
        echo '</div>';
        $first = false;
    }
    foreach ($caixas as $caixa) {
        $id = $prefix . '-caixa-' . (int) $caixa['id'];
        echo '<div class="form-check">';
        echo '<input class="form-check-input" type="radio" name="origem" id="' . e($id) . '" value="caixa:' . (int) $caixa['id'] . '"' . ($first ? ' checked' : '') . ' required>';
        echo '<label class="form-check-label small" for="' . e($id) . '">Caixa: ' . e($caixa['nome'])
            . ' <span class="text-muted">' . e(money($caixa['saldo'])) . '</span></label>';
        echo '</div>';
        $first = false;
    }
    echo '</div>';
};
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Financeiro</h2><div class="page-subtitle">Operações com saldo, conciliação e encargos persistidos.</div></div>
    <?php if (can('financeiro', 'ver')): ?><a href="<?= e(base_url('/gerenciar/movimentacoes')) ?>" class="btn btn-outline-secondary">Consulta geral</a><?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-6 col-xl-2"><div class="card card-erp metric h-100"><div class="metric-label">Saldo total</div><div class="metric-value"><?= e(money($saldoTotal)) ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="card card-erp metric h-100"><div class="metric-label">Saldo em contas</div><div class="metric-value"><?= e(money($saldoContas)) ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="card card-erp metric h-100"><div class="metric-label">Saldo em caixas</div><div class="metric-value"><?= e(money($saldoCaixas)) ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="card card-erp metric h-100"><div class="metric-label">Entradas no mês</div><div class="metric-value text-success"><?= e(money($entradasMes)) ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="card card-erp metric h-100"><div class="metric-label">Saídas no mês</div><div class="metric-value text-danger"><?= e(money($saidasMes)) ?></div></div></div>
    <div class="col-6 col-xl-2"><div class="card card-erp metric h-100"><div class="metric-label">A pagar</div><div class="metric-value"><?= e(money($aPagarPendente)) ?></div><div class="small text-muted">Vencido: <?= e(money($aPagarVencido)) ?></div></div></div>
</div>
<div class="row g-3 mt-1">
    <div class="col-md-6"><div class="card card-erp h-100"><div class="card-header">Encargos do mês</div><div class="card-body"><div class="h4 mb-0"><?= e(money($encargosMes)) ?></div><div class="text-muted small">Juros e multas já registrados em pagamentos e cobranças.</div></div></div></div>
    <div class="col-md-6"><div class="card card-erp h-100"><div class="card-header">Saldos por origem</div><div class="card-body table-responsive">
        <table class="table table-sm mb-0"><thead><tr><th>Tipo</th><th>Nome</th><th class="text-end">Saldo</th></tr></thead><tbody>
        <?php foreach ($contas as $c): ?><tr><td>Conta</td><td><?= e($c['banco']) ?> <?= e($c['agencia']) ?>/<?= e($c['conta']) ?><?= (int) $c['ativo'] === 1 ? '' : ' <span class="badge text-bg-secondary">Inativa</span>' ?></td><td class="text-end"><?= e(money($c['saldo'])) ?></td></tr><?php endforeach; ?>
        <?php foreach ($caixas as $c): ?><tr><td>Caixa</td><td><?= e($c['nome']) ?><?= (int) $c['ativo'] === 1 ? '' : ' <span class="badge text-bg-secondary">Inativo</span>' ?></td><td class="text-end"><?= e(money($c['saldo'])) ?></td></tr><?php endforeach; ?>
        <?php if ($contas === [] && $caixas === []): ?><tr><td colspan="3" class="text-muted">Nenhuma origem cadastrada.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-6"><div class="card card-erp h-100"><div class="card-header">Pagar conta</div><div class="card-body">
    <?php if (can('financeiro', 'editar')): ?>
    <form method="post" action="<?= e(base_url('/financeiro/pagar')) ?>"><?= csrf_field() ?>
        <div class="row g-2">
            <div class="col-md-7"><label class="form-label">Conta a pagar *</label><select name="id" class="form-select form-select-sm" required><option value="">Selecione...</option><?php foreach ($contasPagar as $c): ?><?php if ($c['status'] === 'PENDENTE'): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['descricao']) ?> — <?= e(money($c['valor'])) ?> (<?= e(data_br($c['vencimento'])) ?>)</option><?php endif; ?><?php endforeach; ?></select></div>
            <div class="col-md-5"><label class="form-label">Pagamento em *</label><input type="date" name="pago_em" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-12"><label class="form-label">Origem do débito *</label><?php $origemRadios('pg-top', $contas, $caixas); ?></div>
        </div>
        <div class="mt-3"><button class="btn btn-sm btn-success">Baixar e debitar saldo</button></div>
    </form>
    <?php else: ?><p class="text-muted mb-0">Sem permissão para baixar contas.</p><?php endif; ?>
    </div></div></div>

    <div class="col-lg-6"><div class="card card-erp h-100"><div class="card-header">Transferência entre contas</div><div class="card-body">
    <?php if (can('financeiro', 'criar')): ?>
    <form method="post" action="<?= e(base_url('/financeiro/transferir')) ?>"><?= csrf_field() ?>
        <div class="row g-2">
            <div class="col-md-6"><label class="form-label">Conta origem *</label><select name="conta_origem_id" class="form-select form-select-sm" required><option value="">Selecione...</option><?php foreach ($contas as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['banco']) ?> (<?= e(money($c['saldo'])) ?>)</option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Conta destino *</label><select name="conta_destino_id" class="form-select form-select-sm" required><option value="">Selecione...</option><?php foreach ($contas as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['banco']) ?> (<?= e(money($c['saldo'])) ?>)</option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label">Valor *</label><input type="number" step="0.01" min="0.01" name="valor" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label">Data *</label><input type="date" name="data" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Descrição</label><input name="descricao" class="form-control form-control-sm" maxlength="255" value="Transferência entre contas"></div>
        </div>
        <div class="mt-3"><button class="btn btn-sm btn-primary">Transferir</button></div>
    </form>
    <?php else: ?><p class="text-muted mb-0">Sem permissão para transferir.</p><?php endif; ?>
    </div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-4"><div class="card card-erp h-100"><div class="card-header">Nova despesa</div><div class="card-body">
    <?php if (can('financeiro', 'criar')): ?>
    <form method="post" action="<?= e(base_url('/financeiro/despesa')) ?>"><?= csrf_field() ?>
        <div class="row g-2">
            <div class="col-12"><label class="form-label">Descrição *</label><input name="descricao" class="form-control form-control-sm" maxlength="255" required></div>
            <div class="col-md-6"><label class="form-label">Valor *</label><input type="number" step="0.01" min="0.01" name="valor" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label">Data *</label><input type="date" name="data" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-12"><label class="form-label">Categoria</label><input name="categoria" class="form-control form-control-sm" maxlength="80"></div>
            <div class="col-12"><label class="form-label">Origem *</label><?php $origemRadios('ds', $contas, $caixas); ?></div>
        </div>
        <div class="mt-3"><button class="btn btn-sm btn-primary">Registrar despesa</button></div>
    </form>
    <?php else: ?><p class="text-muted mb-0">Sem permissão para registrar despesas.</p><?php endif; ?>
    </div></div></div>

    <div class="col-lg-4"><div class="card card-erp h-100"><div class="card-header">Movimentação avulsa</div><div class="card-body">
    <?php if (can('financeiro', 'criar')): ?>
    <form method="post" action="<?= e(base_url('/financeiro/movimentacao')) ?>"><?= csrf_field() ?>
        <div class="row g-2">
            <div class="col-md-5"><label class="form-label">Tipo *</label><select name="tipo" class="form-select form-select-sm"><option value="ENTRADA">Entrada</option><option value="SAIDA">Saída</option></select></div>
            <div class="col-md-7"><label class="form-label">Valor *</label><input type="number" step="0.01" min="0.01" name="valor" class="form-control form-control-sm" required></div>
            <div class="col-12"><label class="form-label">Descrição *</label><input name="descricao" class="form-control form-control-sm" maxlength="255" required></div>
            <div class="col-md-6"><label class="form-label">Data *</label><input type="date" name="data" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Categoria</label><input name="categoria" class="form-control form-control-sm" maxlength="80"></div>
            <div class="col-12"><label class="form-label">Origem *</label><?php $origemRadios('mv', $contas, $caixas); ?></div>
        </div>
        <div class="mt-3"><button class="btn btn-sm btn-primary">Registrar movimentação</button></div>
    </form>
    <?php else: ?><p class="text-muted mb-0">Sem permissão para registrar movimentações.</p><?php endif; ?>
    </div></div></div>

    <div class="col-lg-4"><div class="card card-erp h-100"><div class="card-header">Nova conta a pagar</div><div class="card-body">
    <?php if (can('financeiro', 'criar')): ?>
    <form method="post" action="<?= e(base_url('/financeiro/conta-pagar')) ?>"><?= csrf_field() ?>
        <div class="row g-2">
            <div class="col-12"><label class="form-label">Descrição *</label><input name="descricao" class="form-control form-control-sm" maxlength="255" required></div>
            <div class="col-md-6"><label class="form-label">Valor *</label><input type="number" step="0.01" min="0.01" name="valor" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label">Vencimento *</label><input type="date" name="vencimento" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label">Fornecedor</label><input name="fornecedor" class="form-control form-control-sm" maxlength="180"></div>
            <div class="col-md-6"><label class="form-label">Categoria</label><input name="categoria" class="form-control form-control-sm" maxlength="80"></div>
        </div>
        <div class="mt-3"><button class="btn btn-sm btn-primary">Cadastrar pendente</button></div>
    </form>
    <?php else: ?><p class="text-muted mb-0">Sem permissão para cadastrar contas.</p><?php endif; ?>
    </div></div></div>
</div>

<div class="card card-erp mt-3"><div class="card-header">Contas a pagar</div><div class="card-body table-responsive">
    <table class="table table-hover table-erp datatable align-middle w-100"><thead><tr><th>Descrição</th><th>Fornecedor</th><th>Valor</th><th>Vencimento</th><th>Status</th><th>Pago em</th><th class="text-end">Ações</th></tr></thead><tbody>
    <?php foreach ($contasPagar as $c): ?>
        <tr>
            <td><?= e($c['descricao']) ?></td>
            <td><?= e($c['fornecedor'] ?? '-') ?></td>
            <td><?= e(money($c['valor'])) ?></td>
            <td><?= e(data_br($c['vencimento'])) ?></td>
            <td><span class="badge text-bg-<?= $c['status'] === 'PAGO' ? 'success' : ($c['status'] === 'CANCELADO' ? 'secondary' : 'warning') ?>"><?= e($c['status']) ?></span></td>
            <td><?= e(data_br($c['movimentacao_data'] ?? null)) ?></td>
            <td class="text-end text-nowrap">
                <?php if ($c['status'] === 'PENDENTE' && can('financeiro', 'editar')): ?>
                <form method="post" class="d-inline-flex align-items-center gap-1" action="<?= e(base_url('/financeiro/pagar')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="date" name="pago_em" class="form-control form-control-sm" style="width:140px" value="<?= e(date('Y-m-d')) ?>" required><?php $origemRadios('pg-row-' . (int) $c['id'], $contas, $caixas); ?><button class="btn btn-sm btn-success">Pagar</button></form>
                <?php endif; ?>
                <?php if ($c['status'] === 'PENDENTE' && can('financeiro', 'cancelar')): ?>
                <form method="post" class="d-inline" action="<?= e(base_url('/financeiro/contas-pagar/' . (int) $c['id'] . '/cancelar')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" data-confirm="Cancelar esta conta?">Cancelar</button></form>
                <?php endif; ?>
                <?php if ($c['status'] !== 'PENDENTE'): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/gerenciar/contas_pagar')) ?>">Consultar</a><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if ($contasPagar === []): ?><tr><td colspan="7" class="text-muted">Nenhuma conta cadastrada.</td></tr><?php endif; ?>
    </tbody></table>
</div></div>

<div class="card card-erp mt-3"><div class="card-header">Últimas movimentações</div><div class="card-body table-responsive">
    <table class="table table-hover table-erp datatable w-100"><thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Origem / destino</th><th>Categoria</th><th class="text-end">Valor</th><th class="text-end">Ações</th></tr></thead><tbody>
    <?php foreach ($movimentacoes as $m): ?>
        <tr>
            <td><?= e(data_br($m['data'])) ?></td>
            <td><span class="badge text-bg-<?= $m['tipo'] === 'ENTRADA' ? 'success' : ($m['tipo'] === 'SAIDA' ? 'danger' : 'primary') ?>"><?= e($m['tipo']) ?></span></td>
            <td><?= e($m['descricao']) ?></td>
            <td><?= e($m['conta_nome'] ?? $m['caixa_nome'] ?? '-') ?><?= $m['destino_nome'] ? ' → ' . e($m['destino_nome']) : '' ?></td>
            <td><?= e($m['categoria'] ?? '-') ?></td>
            <td class="text-end"><?= e(money($m['valor'])) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/gerenciar/movimentacoes')) ?>">Consultar</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($movimentacoes === []): ?><tr><td colspan="7" class="text-muted">Nenhuma movimentação registrada.</td></tr><?php endif; ?>
    </tbody></table>
</div></div>

<div class="row g-3 mt-1">
    <div class="col-lg-7"><div class="card card-erp h-100"><div class="card-header">Últimas despesas</div><div class="card-body table-responsive">
        <table class="table table-hover table-erp datatable w-100"><thead><tr><th>Data</th><th>Descrição</th><th>Origem</th><th>Categoria</th><th class="text-end">Valor</th><th class="text-end">Ações</th></tr></thead><tbody>
        <?php foreach ($despesas as $d): ?><tr>
            <td><?= e(data_br($d['data'])) ?></td><td><?= e($d['descricao']) ?></td>
            <td><?= e($d['conta_nome'] ?? $d['caixa_nome'] ?? '-') ?></td><td><?= e($d['categoria'] ?? '-') ?></td>
            <td class="text-end"><?= e(money($d['valor'])) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('/gerenciar/despesas')) ?>">Consultar</a></td>
        </tr><?php endforeach; ?>
        <?php if ($despesas === []): ?><tr><td colspan="6" class="text-muted">Nenhuma despesa registrada.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
    <div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Últimos encargos persistidos</div><div class="card-body table-responsive">
        <table class="table table-sm w-100"><thead><tr><th>Competência</th><th>Cliente / parcela</th><th>Tipo</th><th class="text-end">Valor</th></tr></thead><tbody>
        <?php foreach ($encargos as $en): ?><tr>
            <td><?= e(data_br($en['competencia'])) ?></td>
            <td><?= e($en['cliente_nome']) ?> · #<?= (int) $en['parcela_numero'] ?></td>
            <td><?= e($en['tipo']) ?></td><td class="text-end"><?= e(money($en['valor'])) ?></td>
        </tr><?php endforeach; ?>
        <?php if ($encargos === []): ?><tr><td colspan="4" class="text-muted">Nenhum encargo registrado.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
</div>
