<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\DocumentValidator;
use App\Services\MathService;

final class ContratoController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('contratos', 'ver');
        $rows = Database::fetchAll('SELECT co.*, c.nome AS cliente_nome, e.numero AS emprestimo_numero FROM contratos co JOIN clientes c ON c.id = co.cliente_id JOIN emprestimos e ON e.id = co.emprestimo_id ORDER BY co.id DESC');
        $this->view('admin/contratos/index', ['titulo' => 'Contratos', 'rows' => $rows]);
    }

    public function gerar(Request $request): void
    {
        $this->denyIfMissing('contratos', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/emprestimos');
        }
        $emprestimoId = (int) $request->input('emprestimo_id', 0);
        $emprestimo = Database::fetch('SELECT e.*, c.nome AS cliente_nome, c.cpf_cnpj FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id WHERE e.id = ?', [$emprestimoId]);
        if (!$emprestimo) {
            $this->flash('Empréstimo não encontrado.', 'danger');
            $this->redirect('/emprestimos');
        }
        if ((int) Database::scalar('SELECT COUNT(*) FROM contratos WHERE emprestimo_id = ? AND status <> ?', [$emprestimoId, 'CANCELADO']) > 0) {
            $this->flash('Já existe contrato ativo para este empréstimo.', 'warning');
            $this->redirect('/emprestimos/' . $emprestimoId);
        }
        $modelo = Database::fetch('SELECT * FROM modelos_contrato WHERE revisao_juridica = 1 AND ativo = 1 ORDER BY id DESC LIMIT 1');
        if (!$modelo) {
            $this->flash('Nenhum modelo de contrato com revisão jurídica aprovada.', 'danger');
            $this->redirect('/emprestimos/' . $emprestimoId);
        }
        $numero = 'CTR-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $conteudo = strtr((string) $modelo['conteudo'], [
            '{{numero}}' => $numero,
            '{{empresa}}' => e((string) config('empresa_razao_social', 'Empresa')),
            '{{empresa_cnpj}}' => e((string) config('empresa_cnpj', '')),
            '{{cliente}}' => e((string) $emprestimo['cliente_nome']),
            '{{documento}}' => e(DocumentValidator::formatar((string) $emprestimo['cpf_cnpj'])),
            '{{valor}}' => e(number_format((float) $emprestimo['valor_aprovado'], 2, ',', '.')),
            '{{taxa}}' => e((string) $emprestimo['taxa_mensal']),
            '{{taxa_anual}}' => e((string) $emprestimo['taxa_anual']),
            '{{parcelas}}' => e((string) $emprestimo['parcelas']),
            '{{parcela}}' => e(number_format((float) $emprestimo['valor_parcela'], 2, ',', '.')),
            '{{primeiro_vencimento}}' => e(date('d/m/Y', strtotime((string) $emprestimo['primeiro_vencimento']))),
        ]);
        Database::query(
            'INSERT INTO contratos (numero, emprestimo_id, cliente_id, modelo_id, conteudo_html, valor_total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$numero, $emprestimoId, $emprestimo['cliente_id'], $modelo['id'], $conteudo, $emprestimo['total_a_pagar'], 'GERADO']
        );
        $id = (int) Database::pdo()->lastInsertId();
        Audit::registrar('criar', 'contratos', 'contratos', $id, ['numero' => $numero, 'modelo_id' => $modelo['id']]);
        $this->flash('Contrato ' . $numero . ' gerado.');
        $this->redirect('/contratos/' . $id);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('contratos', 'ver');
        $contrato = Database::fetch('SELECT co.*, c.nome AS cliente_nome, e.numero AS emprestimo_numero FROM contratos co JOIN clientes c ON c.id = co.cliente_id JOIN emprestimos e ON e.id = co.emprestimo_id WHERE co.id = ?', [$id]);
        if (!$contrato) {
            $this->flash('Contrato não encontrado.', 'danger');
            $this->redirect('/contratos');
        }
        $aditivos = Database::fetchAll('SELECT * FROM aditivos WHERE contrato_id = ? ORDER BY id DESC', [$id]);
        $this->view('admin/contratos/show', ['titulo' => 'Contrato ' . $contrato['numero'], 'contrato' => $contrato, 'aditivos' => $aditivos]);
    }

    public function pdf(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('contratos', 'exportar');
        $contrato = Database::fetch('SELECT * FROM contratos WHERE id = ?', [$id]);
        if (!$contrato) {
            $this->flash('Contrato não encontrado.', 'danger');
            $this->redirect('/contratos');
        }
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator((string) config('site_titulo', 'ERP Empréstimos'));
        $pdf->SetTitle('Contrato ' . $contrato['numero']);
        $pdf->SetMargins(18, 18, 18);
        $pdf->setAutoPageBreak(true, 16);
        $pdf->AddPage();
        $html = '<style>body{font-family:helvetica;font-size:10pt}h2{color:#0d3b66}footer{font-size:8pt;color:#666}</style>';
        $html .= (string) $contrato['conteudo_html'];
        $html .= '<footer>Contrato ' . e($contrato['numero']) . ' · ' . e($contrato['status']) . ' · gerado em ' . e(date('d/m/Y H:i')) . '</footer>';
        $pdf->writeHTML($html, true, false, false, false, '');
        $pdf->Output('contrato-' . $contrato['numero'] . '.pdf', 'D');
        exit;
    }

    public function assinar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('contratos', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/contratos/' . $id);
        }
        $nome = trim((string) $request->input('nome_assinatura', ''));
        $contrato = Database::fetch('SELECT * FROM contratos WHERE id = ?', [$id]);
        if (!$contrato || mb_strlen($nome) < 3 || $contrato['status'] === 'ASSINADO') {
            $this->flash('Não foi possível registrar a assinatura.', 'danger');
            $this->redirect('/contratos/' . ($contrato['id'] ?? $id));
        }
        $hash = hash('sha256', $nome . '|' . $contrato['numero'] . '|' . date('Y-m-d H:i:s') . '|' . $request->ip());
        Database::query("UPDATE contratos SET assinatura_cliente = ?, assinatura_empresa = ?, assinado_em = NOW(), status = 'ASSINADO' WHERE id = ?", [$hash, hash('sha256', (string) config('empresa_cnpj', '') . $contrato['numero']), $id]);
        Audit::registrar('editar', 'contratos', 'contratos', $id, ['acao' => 'assinar', 'signatario' => $nome]);
        $this->flash('Contrato assinado digitalmente no sistema.');
        $this->redirect('/contratos/' . $id);
    }
}
