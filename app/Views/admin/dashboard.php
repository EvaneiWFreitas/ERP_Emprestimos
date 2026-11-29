<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="page-title">Dashboard financeiro</h2><div class="page-subtitle">Indicadores apurados diretamente das operações registradas.</div></div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-dark border">Licença: <?= e($licenca['status']) ?> · <?= (int) $licenca['dias_restantes'] ?> dias</span>
        <a href="<?= e(base_url('/site')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Ver site público</a>
    </div>
</div>
<?php if (can('solicitacoes', 'ver') && (int) $stats['solicitacoes_site_novas'] > 0): ?>
<div class="alert alert-warning d-flex justify-content-between align-items-center gap-3">
    <div><i class="bi bi-bell me-2"></i><strong>Contratações online:</strong> <?= (int) $stats['solicitacoes_site_novas'] ?> aguardando análise.</div>
    <a href="<?= e(base_url('/contratacoes-online?status=NOVA')) ?>" class="btn btn-sm btn-outline-warning text-nowrap">Abrir contratações</a>
</div>
<?php endif; ?>
<?php
$cards = [
    ['Total de clientes', $stats['clientes'], 'people', 'primary'],
    ['Pessoa física', $stats['clientes_pf'], 'person', 'info'],
    ['Pessoa jurídica', $stats['clientes_pj'], 'building', 'info'],
    ['Empréstimos ativos', $stats['emprestimos_ativos'], 'cash-stack', 'success'],
    ['Em análise', $stats['emprestimos_analise'], 'hourglass-split', 'warning'],
    ['Recusados', $stats['emprestimos_recusados'], 'x-circle', 'danger'],
    ['Valor empréstimo', money($stats['total_emprestado']), 'bank', 'primary'],
    ['Valor a pagar', money($stats['valor_a_pagar']), 'credit-card', 'warning'],
    ['Lucro do mês', money($stats['lucro_mes']), 'graph-up-arrow', 'success'],
    ['Total recebido', money($stats['total_recebido']), 'currency-dollar', 'success'],
    ['Total a receber', money($stats['total_a_receber']), 'wallet2', 'info'],
    ['Parcelas vencidas', $stats['parcelas_vencidas'], 'calendar-x', 'danger'],
    ['Valores em atraso', money($stats['valores_atraso']), 'exclamation-triangle', 'danger'],
    ['Juros recebidos', money($stats['juros_recebidos']), 'graph-up', 'success'],
    ['Multas recebidas', money($stats['multas_recebidas']), 'receipt', 'success'],
    ['Inadimplência', number_format($stats['inadimplencia'], 2, ',', '.') . '%', 'pie-chart', 'warning'],
    ['Saldo financeiro', money($stats['saldo_financeiro']), 'coin', 'primary'],
    ['Contratos ativos', $stats['contratos_ativos'], 'file-earmark-check', 'info'],
    ['Contratações online', $stats['solicitacoes_site'], 'person-badge', 'primary'],
    ['Contratações novas', $stats['solicitacoes_site_novas'], 'envelope-open', 'warning'],
    ['Mensagens do site', $stats['mensagens_site_novas'], 'chat-text', 'info'],
];
?>
<div class="row g-3">
    <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card card-erp stat-card h-100 anim-in">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="text-muted small"><?= e($label) ?></span>
                        <i class="bi bi-<?= e($icon) ?> text-<?= e($color) ?>"></i>
                    </div>
                    <div class="stat-value mt-2"><?= e((string) $value) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php
$graficoLargura = 900;
$graficoAltura = 220;
$graficoEsquerda = 42;
$graficoDireita = 18;
$graficoTopo = 24;
$graficoBase = 188;
$graficoUtil = $graficoBase - $graficoTopo;
$valoresGrafico = array_merge($series['entradasMes'], $series['lucroMes']);
$graficoMaximo = max(1.0, $valoresGrafico === [] ? 1.0 : max($valoresGrafico));
$graficoPasso = ($graficoLargura - $graficoEsquerda - $graficoDireita) / max(1, count($series['diasMes']));
$barrasGrafico = '';
$pontosGrafico = [];
$rotulosGrafico = '';
foreach ($series['diasMes'] as $indice => $dia) {
    $entrada = (float) $series['entradasMes'][$indice];
    $lucro = (float) $series['lucroMes'][$indice];
    $x = round($graficoEsquerda + $indice * $graficoPasso + $graficoPasso * 0.18, 2);
    $larguraBarra = round(max(3, $graficoPasso * 0.52), 2);
    $alturaBarra = round($entrada / $graficoMaximo * $graficoUtil, 2);
    $yBarra = round($graficoBase - $alturaBarra, 2);
    $barrasGrafico .= '<rect x="' . $x . '" y="' . $yBarra . '" width="' . $larguraBarra . '" height="' . $alturaBarra . '" rx="3" fill="rgba(13,59,102,.55)"><title>Dia ' . e($dia) . ': entradas ' . e(money($entrada)) . ', lucro ' . e(money($lucro)) . '</title></rect>';
    $px = round($x + $larguraBarra / 2, 2);
    $py = round($graficoBase - $lucro / $graficoMaximo * $graficoUtil, 2);
    $pontosGrafico[] = $px . ',' . $py;
    $rotulosGrafico .= '<text x="' . $px . '" y="' . ($graficoBase + 16) . '" text-anchor="middle" font-size="10" fill="#6c7685">' . e($dia) . '</text>';
}
$linhasGrafico = '';
foreach ($pontosGrafico as $indice => $ponto) {
    [$x, $y] = explode(',', $ponto);
    $linhasGrafico .= '<circle cx="' . $x . '" cy="' . $y . '" r="3" fill="#198754" stroke="#fff" stroke-width="1"><title>Dia ' . e($series['diasMes'][$indice]) . ': lucro ' . e(money($series['lucroMes'][$indice])) . '</title></circle>';
}
?>
<div class="row g-3 mt-1">
    <div class="col-12"><div class="card card-erp h-100"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><span>Lucros de todas as entradas do mês</span><span class="text-muted small">Juros contratuais, juros de mora e multas recebidos por dia</span></div><div class="card-body">
        <div class="d-flex flex-wrap gap-3 small text-muted mb-2"><span><i class="bi bi-square-fill text-primary"></i> Entradas</span><span><i class="bi bi-graph-up text-success"></i> Lucro</span></div>
        <svg class="w-100" viewBox="0 0 <?= $graficoLargura ?> <?= $graficoAltura ?>" role="img" aria-label="Gráfico de entradas e lucros por dia do mês" style="height:auto">
            <line x1="<?= $graficoEsquerda ?>" y1="<?= $graficoBase ?>" x2="<?= $graficoLargura - $graficoDireita ?>" y2="<?= $graficoBase ?>" stroke="rgba(120,130,150,.35)" />
            <line x1="<?= $graficoEsquerda ?>" y1="<?= $graficoTopo ?>" x2="<?= $graficoEsquerda ?>" y2="<?= $graficoBase ?>" stroke="rgba(120,130,150,.35)" />
            <text x="<?= $graficoEsquerda - 6 ?>" y="<?= $graficoTopo + 4 ?>" text-anchor="end" font-size="10" fill="#6c7685"><?= e(money($graficoMaximo)) ?></text>
            <text x="<?= $graficoEsquerda - 6 ?>" y="<?= $graficoBase + 4 ?>" text-anchor="end" font-size="10" fill="#6c7685">0</text>
            <?= $barrasGrafico ?>
            <polyline points="<?= e(implode(' ', $pontosGrafico)) ?>" fill="none" stroke="#198754" stroke-width="3" stroke-linejoin="round" />
            <?= $linhasGrafico ?>
            <?= $rotulosGrafico ?>
        </svg>
    </div></div></div>
    <div class="col-lg-6"><div class="card card-erp h-100"><div class="card-header">Empréstimos por mês e evolução da carteira</div><div class="card-body"><canvas id="chartEmprestimos" height="110"></canvas></div></div></div>
    <div class="col-lg-6"><div class="card card-erp h-100"><div class="card-header">Receitas x despesas mensais</div><div class="card-body"><canvas id="chartFinanceiro" height="110"></canvas></div></div></div>
    <div class="col-lg-6"><div class="card card-erp h-100"><div class="card-header">Pagamentos recebidos</div><div class="card-body"><canvas id="chartPagamentos" height="110"></canvas></div></div></div>
    <div class="col-lg-6"><div class="card card-erp h-100"><div class="card-header">Inadimplência por mês de vencimento (%)</div><div class="card-body"><canvas id="chartInadimplencia" height="110"></canvas></div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-7"><div class="card card-erp h-100"><div class="card-header">Últimos empréstimos</div><div class="card-body table-responsive">
        <table class="table table-sm table-erp"><thead><tr><th>Número</th><th>Cliente</th><th>Valor</th><th>Status</th><th>Liberação</th></tr></thead><tbody>
        <?php foreach ($recentLoans as $loan): ?>
            <tr><td><a href="<?= e(base_url('/emprestimos/' . $loan['id'])) ?>"><?= e($loan['numero']) ?></a></td><td><?= e($loan['cliente']) ?></td><td><?= e(money($loan['valor_aprovado'])) ?></td><td><?= e($loan['status']) ?></td><td><?= e(data_br($loan['data_liberacao'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if ($recentLoans === []): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum empréstimo registrado.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
    <div class="col-lg-5"><div class="card card-erp h-100"><div class="card-header">Próximos vencimentos (30 dias)</div><div class="card-body table-responsive">
        <table class="table table-sm table-erp"><thead><tr><th>Vencimento</th><th>Cliente</th><th>Valor</th></tr></thead><tbody>
        <?php foreach ($upcoming as $item): ?>
            <tr><td><?= e(data_br($item['vencimento'])) ?></td><td><?= e($item['cliente']) ?></td><td><?= e(money($item['valor_parcela'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if ($upcoming === []): ?><tr><td colspan="3" class="text-center text-muted py-4">Nenhum vencimento no período.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="card card-erp h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-person-badge me-1"></i>Contratações online <span class="badge bg-warning text-dark ms-1"><?= (int) ($stats['solicitacoes_site_novas'] ?? 0) ?> novas</span></span>
                <?php if (can('solicitacoes', 'ver')): ?><a href="<?= e(base_url('/contratacoes-online')) ?>" class="btn btn-sm btn-outline-primary">Ver todas</a><?php endif; ?>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm table-erp"><thead><tr><th>Protocolo</th><th>Solicitante</th><th>Produto</th><th>Valor</th><th>Status</th><th>Data</th></tr></thead><tbody>
                <?php foreach ($onlineRequests as $item): ?>
                    <tr><td><?php if (can('solicitacoes', 'ver')): ?><a href="<?= e(base_url('/contratacoes-online/' . $item['id'])) ?>"><?= e($item['protocolo']) ?></a><?php else: ?><?= e($item['protocolo']) ?><?php endif; ?></td><td><?= e($item['nome']) ?></td><td><?= e($item['produto'] ?? '-') ?></td><td><?= e(money($item['valor_solicitado'])) ?></td><td><?= e($item['status']) ?></td><td><?= e(data_br($item['created_at'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if ($onlineRequests === []): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma solicitação recebida pelo site.</td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-erp h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-chat-text me-1"></i>Mensagens recebidas</span>
                <?php if (can('site', 'ver')): ?><a href="<?= e(base_url('/gerenciar/contatos_site')) ?>" class="btn btn-sm btn-outline-primary">Ver todas</a><?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($siteMessages === []): ?><p class="text-muted text-center py-4 mb-0">Nenhuma mensagem recebida.</p><?php endif; ?>
                <?php foreach ($siteMessages as $item): ?>
                    <div class="d-flex justify-content-between align-items-start border-bottom py-2">
                        <div><div class="fw-semibold small"><?= e($item['nome']) ?></div><div class="text-muted small"><?= e($item['assunto']) ?></div></div>
                        <span class="text-muted small ms-2"><?= e(data_br($item['created_at'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const series = <?= json_encode($series, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?>;
    const gridColor = 'rgba(120,130,150,.15)';
    const baseOptions = { responsive: true, plugins: { legend: { labels: { color: '#6c7685' } } }, scales: { x: { ticks: { color: '#6c7685' }, grid: { color: gridColor } }, y: { ticks: { color: '#6c7685' }, grid: { color: gridColor }, beginAtZero: true } } };
    new Chart(document.getElementById('chartEmprestimos'), { type: 'bar', data: { labels: series.labels, datasets: [ { label: 'Valor emprestado', data: series.emprestimos, backgroundColor: 'rgba(31,122,140,.65)' }, { label: 'Carteira acumulada', data: series.carteira, type: 'line', borderColor: '#e9b949', tension: .3 } ] }, options: baseOptions });
    new Chart(document.getElementById('chartFinanceiro'), { type: 'line', data: { labels: series.labels, datasets: [ { label: 'Receitas', data: series.receitas, borderColor: '#198754', tension: .3 }, { label: 'Despesas', data: series.despesas, borderColor: '#dc3545', tension: .3 } ] }, options: baseOptions });
    new Chart(document.getElementById('chartPagamentos'), { type: 'bar', data: { labels: series.labels, datasets: [ { label: 'Pagamentos', data: series.pagamentos, backgroundColor: 'rgba(13,59,102,.7)' } ] }, options: baseOptions });
    new Chart(document.getElementById('chartInadimplencia'), { type: 'line', data: { labels: series.labels, datasets: [ { label: 'Inadimplência %', data: series.inadimplencia, borderColor: '#fd7e14', tension: .3 } ] }, options: baseOptions });
});
</script>
