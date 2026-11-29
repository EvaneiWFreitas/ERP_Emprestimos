<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\MathService;

final class RelatorioController extends Controller
{
    private const TIPOS = [
        'carteira' => 'Carteira de empréstimos',
        'inadimplencia' => 'Inadimplência por parcela',
        'recebimentos' => 'Recebimentos',
        'fluxo' => 'Fluxo de caixa',
    ];

    public function index(Request $request): void
    {
        $this->denyIfMissing('relatorios', 'ver');
        $inicio = $this->dateInput($request, 'inicio', date('Y-m-01'));
        $fim = $this->dateInput($request, 'fim', date('Y-m-t'));
        $tipo = array_key_exists((string) $request->input('tipo', 'carteira'), self::TIPOS) ? (string) $request->input('tipo') : 'carteira';
        $resultado = $this->query($tipo, $inicio, $fim);
        $this->view('admin/relatorios/index', [
            'titulo' => 'Relatórios',
            'tipos' => self::TIPOS,
            'tipo' => $tipo,
            'inicio' => $inicio,
            'fim' => $fim,
            'colunas' => $resultado['colunas'],
            'linhas' => $resultado['linhas'],
            'total' => $resultado['total'],
        ]);
    }

    public function exportar(Request $request): void
    {
        $this->denyIfMissing('relatorios', 'exportar');
        $inicio = $this->dateInput($request, 'inicio', date('Y-m-01'));
        $fim = $this->dateInput($request, 'fim', date('Y-m-t'));
        $tipo = array_key_exists((string) $request->input('tipo', 'carteira'), self::TIPOS) ? (string) $request->input('tipo') : 'carteira';
        $formato = (string) $request->input('formato', 'csv') === 'pdf' ? 'pdf' : 'csv';
        $resultado = $this->query($tipo, $inicio, $fim);
        Audit::registrar('exportar', 'relatorios', null, null, ['tipo' => $tipo, 'formato' => $formato, 'inicio' => $inicio, 'fim' => $fim]);

        $nome = 'relatorio-' . $tipo . '-' . $inicio . '-a-' . $fim;
        if ($formato === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nome . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map([self::class, 'seguroCsv'], $resultado['colunas']), ';', '"', '\\');
            foreach ($resultado['linhas'] as $linha) {
                $valores = array_map(static fn ($v) => is_float($v) ? number_format($v, 2, ',', '') : (string) $v, $linha);
                fputcsv($out, array_map([self::class, 'seguroCsv'], $valores), ';', '"', '\\');
            }
            fclose($out);
            exit;
        }

        $pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator((string) config('site_titulo', 'ERP Empréstimos'));
        $pdf->SetTitle(self::TIPOS[$tipo]);
        $pdf->SetMargins(10, 15, 10);
        $pdf->setAutoPageBreak(true, 12);
        $pdf->AddPage();
        $html = '<h2>' . e(self::TIPOS[$tipo]) . '</h2><p>Período: ' . e(data_br($inicio)) . ' a ' . e(data_br($fim)) . '</p>';
        $html .= '<table border="1" cellpadding="3"><thead><tr style="background-color:#eef2f7;">';
        foreach ($resultado['colunas'] as $coluna) $html .= '<th><b>' . e($coluna) . '</b></th>';
        $html .= '</tr></thead><tbody>';
        foreach ($resultado['linhas'] as $linha) {
            $html .= '<tr>';
            foreach ($linha as $valor) {
                $texto = is_float($valor) ? 'R$ ' . number_format($valor, 2, ',', '.') : (string) $valor;
                $html .= '<td>' . e($texto) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table><p><b>Total de registros:</b> ' . count($resultado['linhas']) . '</p>';
        $pdf->writeHTML($html, true, false, false, false, '');
        $pdf->Output($nome . '.pdf', 'D');
        exit;
    }

    private function query(string $tipo, string $inicio, string $fim): array
    {
        return match ($tipo) {
            'carteira' => [
                'colunas' => ['Número', 'Cliente', 'Produto', 'Valor aprovado', 'Parcelas', 'Pagas', 'Status', 'Liberação'],
                'linhas' => Database::fetchAll(
                    'SELECT e.numero, c.nome, COALESCE(p.nome, "-"), e.valor_aprovado, e.parcelas,
                            (SELECT COUNT(*) FROM parcelas pa WHERE pa.emprestimo_id = e.id AND pa.situacao = ?),
                            e.status, e.data_liberacao
                     FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id
                     LEFT JOIN produtos_emprestimo p ON p.id = e.produto_id
                     WHERE e.data_liberacao BETWEEN ? AND ? ORDER BY e.data_liberacao',
                    ['PAGA', $inicio, $fim]
                ),
                'total' => (float) Database::scalar('SELECT COALESCE(SUM(valor_aprovado),0) FROM emprestimos WHERE data_liberacao BETWEEN ? AND ?', [$inicio, $fim]),
            ],
            'inadimplencia' => [
                'colunas' => ['Empréstimo', 'Cliente', 'Parcela', 'Vencimento', 'Dias atraso', 'Saldo em aberto', 'Situação'],
                'linhas' => Database::fetchAll(
                    'SELECT e.numero, c.nome, pa.numero, pa.vencimento, DATEDIFF(CURDATE(), pa.vencimento),
                            GREATEST(0, pa.valor_parcela + pa.juros_mora + pa.multa - pa.valor_pago), pa.situacao
                     FROM parcelas pa JOIN emprestimos e ON e.id = pa.emprestimo_id
                     JOIN clientes c ON c.id = e.cliente_id
                     WHERE pa.vencimento BETWEEN ? AND ? AND pa.situacao <> ? ORDER BY pa.vencimento',
                    [$inicio, $fim, 'PAGA']
                ),
                'total' => (float) Database::scalar('SELECT COALESCE(SUM(GREATEST(0, valor_parcela + juros_mora + multa - valor_pago)),0) FROM parcelas WHERE vencimento BETWEEN ? AND ? AND situacao <> ?', [$inicio, $fim, 'PAGA']),
            ],
            'recebimentos' => [
                'colunas' => ['Número', 'Cliente', 'Data', 'Valor', 'Meio', 'Tipo', 'Status'],
                'linhas' => Database::fetchAll(
                    'SELECT p.numero, c.nome, p.data_pagamento, p.valor, p.meio_pagamento, p.tipo, p.status
                     FROM pagamentos p JOIN clientes c ON c.id = p.cliente_id
                     WHERE p.data_pagamento BETWEEN ? AND ? ORDER BY p.data_pagamento',
                    [$inicio, $fim]
                ),
                'total' => (float) Database::scalar('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE data_pagamento BETWEEN ? AND ? AND status = ?', [$inicio, $fim, 'CONFIRMADO']),
            ],
            default => [
                'colunas' => ['Data', 'Tipo', 'Descrição', 'Categoria', 'Valor'],
                'linhas' => Database::fetchAll('SELECT data, tipo, descricao, COALESCE(categoria, "-"), valor FROM movimentacoes_financeiras WHERE data BETWEEN ? AND ? ORDER BY data', [$inicio, $fim]),
                'total' => MathService::roundMoney((float) Database::scalar("SELECT COALESCE(SUM(CASE WHEN tipo = 'ENTRADA' THEN valor ELSE -valor END),0) FROM movimentacoes_financeiras WHERE data BETWEEN ? AND ?", [$inicio, $fim])),
            ],
        };
    }

    private function dateInput(Request $request, string $field, string $default): string
    {
        $value = (string) $request->input($field, $default);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : $default;
    }

    private static function seguroCsv(mixed $valor): string
    {
        $texto = (string) $valor;
        return preg_match('/^[\s]*[=+\-@]/', $texto) ? "'" . $texto : $texto;
    }
}
