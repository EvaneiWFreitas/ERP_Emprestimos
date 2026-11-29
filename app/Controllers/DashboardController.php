<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\LicenseService;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $hoje = date('Y-m-d');
        $stats = [
            'clientes' => (int) Database::scalar('SELECT COUNT(*) FROM clientes'),
            'clientes_pf' => (int) Database::scalar("SELECT COUNT(*) FROM clientes WHERE tipo = 'PF'"),
            'clientes_pj' => (int) Database::scalar("SELECT COUNT(*) FROM clientes WHERE tipo = 'PJ'"),
            'emprestimos_ativos' => (int) Database::scalar("SELECT COUNT(*) FROM emprestimos WHERE status = 'LIBERADO'"),
            'emprestimos_analise' => (int) Database::scalar("SELECT COUNT(*) FROM emprestimos WHERE status = 'ANALISE'"),
            'emprestimos_aprovados' => (int) Database::scalar("SELECT COUNT(*) FROM emprestimos WHERE status IN ('APROVADO','LIBERADO')"),
            'emprestimos_recusados' => (int) Database::scalar("SELECT COUNT(*) FROM solicitacoes WHERE status = 'REPROVADA'"),
            'total_emprestado' => (float) Database::scalar("SELECT COALESCE(SUM(valor_aprovado),0) FROM emprestimos WHERE status NOT IN ('CANCELADO','ANALISE')"),
            'valor_a_pagar' => (float) Database::scalar("SELECT COALESCE(SUM(total_a_pagar),0) FROM emprestimos WHERE status NOT IN ('CANCELADO','ANALISE')"),
            'total_recebido' => (float) Database::scalar("SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE status = 'CONFIRMADO'"),
            'total_a_receber' => (float) Database::scalar("SELECT COALESCE(SUM(GREATEST(valor_parcela - valor_pago, 0)),0) FROM parcelas WHERE situacao NOT IN ('PAGA','CANCELADA','RENEGOCIADA')"),
            'parcelas_vencidas' => (int) Database::scalar("SELECT COUNT(*) FROM parcelas WHERE vencimento < ? AND situacao NOT IN ('PAGA','CANCELADA','RENEGOCIADA')", [$hoje]),
            'valores_atraso' => (float) Database::scalar("SELECT COALESCE(SUM(GREATEST(valor_parcela - valor_pago, 0) + juros_mora + multa),0) FROM parcelas WHERE vencimento < ? AND situacao NOT IN ('PAGA','CANCELADA','RENEGOCIADA')", [$hoje]),
            'juros_recebidos' => (float) Database::scalar('SELECT COALESCE(SUM(juros_mora),0) FROM pagamentos WHERE status = ?', ['CONFIRMADO']),
            'multas_recebidas' => (float) Database::scalar('SELECT COALESCE(SUM(multa),0) FROM pagamentos WHERE status = ?', ['CONFIRMADO']),
            'contratos_ativos' => (int) Database::scalar("SELECT COUNT(*) FROM contratos WHERE status IN ('GERADO','ASSINADO')"),
            'solicitacoes_site' => can('solicitacoes', 'ver') ? (int) Database::scalar("SELECT COUNT(*) FROM solicitacoes WHERE origem = 'SITE'") : 0,
            'solicitacoes_site_novas' => can('solicitacoes', 'ver') ? (int) Database::scalar("SELECT COUNT(*) FROM solicitacoes WHERE origem = 'SITE' AND status = 'NOVA'") : 0,
            'mensagens_site_novas' => can('site', 'ver') ? (int) Database::scalar("SELECT COUNT(*) FROM contatos_site WHERE status = 'NOVO'") : 0,
        ];
        $stats['saldo_financeiro'] = (float) Database::scalar(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'ENTRADA' THEN valor ELSE -valor END),0) FROM movimentacoes_financeiras WHERE tipo <> 'TRANSFERENCIA'"
        );
        $stats['inadimplencia'] = $stats['total_a_receber'] > 0
            ? round($stats['valores_atraso'] / $stats['total_a_receber'] * 100, 2) : 0.0;

        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[] = date('Y-m', strtotime("first day of -{$i} months"));
        }

        $loansByMonth = Database::fetchAll(
            "SELECT DATE_FORMAT(data_liberacao, '%Y-%m') AS mes, COUNT(*) AS qtd, COALESCE(SUM(valor_aprovado),0) AS total
             FROM emprestimos WHERE data_liberacao >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY mes ORDER BY mes"
        );
        $incomeByMonth = Database::fetchAll(
            "SELECT DATE_FORMAT(data_pagamento, '%Y-%m') AS mes, COALESCE(SUM(valor),0) AS total, COUNT(*) AS qtd
             FROM pagamentos WHERE status = 'CONFIRMADO' AND data_pagamento >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY mes ORDER BY mes"
        );
        $expenseByMonth = Database::fetchAll(
            "SELECT DATE_FORMAT(data, '%Y-%m') AS mes, COALESCE(SUM(valor),0) AS total
             FROM despesas WHERE data >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY mes ORDER BY mes"
        );
        $overdueByMonth = Database::fetchAll(
            "SELECT DATE_FORMAT(vencimento, '%Y-%m') AS mes,
              SUM(CASE WHEN vencimento < CURDATE() AND situacao NOT IN ('PAGA','CANCELADA') THEN 1 ELSE 0 END) AS atrasadas,
              COUNT(*) AS total FROM parcelas WHERE vencimento >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
              GROUP BY mes ORDER BY mes"
        );
        $profitByDay = Database::fetchAll(
            "SELECT DAY(p.data_pagamento) AS dia,
              COALESCE(SUM(p.valor),0) AS entradas,
              COALESCE(SUM(p.juros_mora + p.multa - p.desconto),0) +
              COALESCE(SUM(CASE WHEN pa.situacao = 'PAGA' AND p.id = (
                  SELECT MIN(p2.id) FROM pagamentos p2 WHERE p2.parcela_id = pa.id AND p2.status = 'CONFIRMADO'
              ) THEN pa.valor_juros ELSE 0 END),0) AS lucro
             FROM pagamentos p LEFT JOIN parcelas pa ON pa.id = p.parcela_id
             WHERE p.status = 'CONFIRMADO'
               AND p.data_pagamento >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
               AND p.data_pagamento < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)
             GROUP BY dia ORDER BY dia"
        );

        $series = ['labels' => [], 'emprestimos' => [], 'receitas' => [], 'despesas' => [], 'pagamentos' => [], 'inadimplencia' => [], 'carteira' => [], 'diasMes' => [], 'entradasMes' => [], 'lucroMes' => []];
        $acumulado = 0.0;
        foreach ($months as $month) {
            $label = date('m/Y', strtotime($month . '-01'));
            $loan = self::pick($loansByMonth, $month, 'total');
            $income = self::pick($incomeByMonth, $month, 'total');
            $expense = self::pick($expenseByMonth, $month, 'total');
            $overdue = self::pick($overdueByMonth, $month, 'atrasadas');
            $totalParcels = self::pick($overdueByMonth, $month, 'total');
            $acumulado += $loan;

            $series['labels'][] = $label;
            $series['emprestimos'][] = round($loan, 2);
            $series['receitas'][] = round($income, 2);
            $series['despesas'][] = round($expense, 2);
            $series['pagamentos'][] = (int) self::pick($incomeByMonth, $month, 'qtd');
            $series['inadimplencia'][] = $totalParcels > 0 ? round($overdue / $totalParcels * 100, 2) : 0;
            $series['carteira'][] = round($acumulado, 2);
        }

        $lucroMes = 0.0;
        for ($dia = 1; $dia <= (int) date('j'); $dia++) {
            $entrada = self::pickDia($profitByDay, $dia, 'entradas');
            $lucro = max(0.0, self::pickDia($profitByDay, $dia, 'lucro'));
            $series['diasMes'][] = str_pad((string) $dia, 2, '0', STR_PAD_LEFT);
            $series['entradasMes'][] = round($entrada, 2);
            $series['lucroMes'][] = round($lucro, 2);
            $lucroMes += $lucro;
        }
        $stats['lucro_mes'] = round($lucroMes, 2);

        $recentLoans = Database::fetchAll(
            'SELECT e.id, e.numero, e.valor_aprovado, e.status, e.data_liberacao, c.nome AS cliente
             FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id ORDER BY e.id DESC LIMIT 6'
        );
        $upcoming = Database::fetchAll(
            "SELECT p.vencimento, p.valor_parcela, c.nome AS cliente FROM parcelas p
             JOIN emprestimos e ON e.id = p.emprestimo_id JOIN clientes c ON c.id = e.cliente_id
             WHERE p.situacao NOT IN ('PAGA','CANCELADA') AND p.vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             ORDER BY p.vencimento LIMIT 6"
        );
        $onlineRequests = can('solicitacoes', 'ver')
            ? Database::fetchAll(
                "SELECT s.id, s.protocolo, s.nome, s.valor_solicitado, s.status, s.created_at, p.nome AS produto
                 FROM solicitacoes s LEFT JOIN produtos_emprestimo p ON p.id = s.produto_id
                 WHERE s.origem = 'SITE' ORDER BY s.id DESC LIMIT 6"
            )
            : [];
        $siteMessages = can('site', 'ver')
            ? Database::fetchAll('SELECT id, nome, assunto, status, created_at FROM contatos_site ORDER BY id DESC LIMIT 6')
            : [];

        if (!can('relatorios', 'ver') && !can('financeiro', 'ver') && !can('emprestimos', 'ver')) {
            foreach (['emprestimos_ativos', 'emprestimos_analise', 'emprestimos_aprovados', 'emprestimos_recusados', 'total_emprestado', 'valor_a_pagar', 'total_recebido', 'total_a_receber', 'parcelas_vencidas', 'valores_atraso', 'juros_recebidos', 'multas_recebidas', 'lucro_mes', 'contratos_ativos'] as $chave) {
                $stats[$chave] = 0;
            }
            $stats['saldo_financeiro'] = 0.0;
            $stats['inadimplencia'] = 0.0;
            foreach (['emprestimos', 'receitas', 'despesas', 'pagamentos', 'inadimplencia', 'carteira'] as $chave) {
                $series[$chave] = array_fill(0, count($series['labels']), 0);
            }
            foreach (['entradasMes', 'lucroMes'] as $chave) {
                $series[$chave] = array_fill(0, count($series['diasMes']), 0);
            }
            $recentLoans = [];
            $upcoming = [];
        }

        $this->view('admin/dashboard', [
            'titulo' => 'Dashboard',
            'stats' => $stats,
            'series' => $series,
            'recentLoans' => $recentLoans,
            'upcoming' => $upcoming,
            'onlineRequests' => $onlineRequests,
            'siteMessages' => $siteMessages,
            'licenca' => LicenseService::validate(),
        ]);
    }

    /** @param array<int,array<string,mixed>> $rows */
    private static function pick(array $rows, string $month, string $field): float
    {
        foreach ($rows as $row) {
            if (($row['mes'] ?? '') === $month) {
                return (float) ($row[$field] ?? 0);
            }
        }
        return 0.0;
    }

    /** @param array<int,array<string,mixed>> $rows */
    private static function pickDia(array $rows, int $dia, string $field): float
    {
        foreach ($rows as $row) {
            if ((int) ($row['dia'] ?? 0) === $dia) {
                return (float) ($row[$field] ?? 0);
            }
        }
        return 0.0;
    }
}
