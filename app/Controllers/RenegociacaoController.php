<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\AmortizationService;
use App\Services\LegalComplianceService;
use App\Services\MathService;

final class RenegociacaoController extends Controller
{
    private const STATUS = ['PENDENTE', 'APROVADA', 'CANCELADA', 'QUITADA'];
    private const ABERTAS = ['PENDENTE', 'A_VENCER', 'VENCIDA', 'PARCIAL'];
    private const BLOQUEADAS = ['QUITADO', 'CANCELADO'];

    public function index(Request $request): void
    {
        $this->denyIfMissing('renegociacoes', 'ver');
        $status = (string) $request->input('status', '');
        $where = ['1=1'];
        $params = [];
        if (in_array($status, self::STATUS, true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }
        $rows = Database::fetchAll(
            'SELECT r.*, e.numero AS emprestimo_numero, c.nome AS cliente_nome, u.nome AS usuario_nome,
                    (SELECT COUNT(*) FROM aditivos a JOIN contratos co ON co.id = a.contrato_id
                      WHERE co.emprestimo_id = r.emprestimo_id) AS aditivos,
                    (SELECT id FROM contratos co WHERE co.emprestimo_id = r.emprestimo_id
                      ORDER BY co.id DESC LIMIT 1) AS contrato_id
             FROM renegociacoes r
             JOIN emprestimos e ON e.id = r.emprestimo_id
             JOIN clientes c ON c.id = r.cliente_id
             LEFT JOIN usuarios u ON u.id = r.usuario_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY r.id DESC',
            $params
        );
        $this->view('admin/renegociacoes/index', [
            'titulo' => 'Renegociações',
            'rows' => $rows,
            'status' => $status,
            'statuses' => self::STATUS,
        ]);
    }

    public function form(Request $request): void
    {
        $this->denyIfMissing('renegociacoes', 'criar');
        $emprestimoId = (int) $request->input('emprestimo_id', 0);
        $emprestimos = Database::fetchAll(
            'SELECT e.*, c.nome AS cliente_nome, p.nome AS produto_nome
             FROM emprestimos e
             JOIN clientes c ON c.id = e.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = e.produto_id
             WHERE e.status NOT IN (\'QUITADO\',\'CANCELADO\') ORDER BY e.id DESC'
        );
        $selecionado = null;
        foreach ($emprestimos as $emprestimo) {
            if ((int) $emprestimo['id'] === $emprestimoId) {
                $selecionado = $emprestimo;
                break;
            }
        }
        $this->view('admin/renegociacoes/form', [
            'titulo' => 'Nova renegociação',
            'emprestimos' => $emprestimos,
            'emprestimo' => $selecionado,
        ]);
    }

    public function salvar(Request $request): void
    {
        $this->denyIfMissing('renegociacoes', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/renegociacoes');
        }
        $emprestimoId = (int) $request->input('emprestimo_id', 0);
        $emprestimo = $this->findEmprestimo($emprestimoId);
        if (!$emprestimo || in_array($emprestimo['status'], self::BLOQUEADAS, true)) {
            $this->flash('Empréstimo indisponível para renegociação.', 'danger');
            $this->redirect('/renegociacoes/novo');
        }
        $produto = $this->produtoDoEmprestimo($emprestimo);
        $errosJuridicos = $produto !== null
            ? LegalComplianceService::validateProduct($produto)
            : ['Produto do empréstimo não localizado.'];
        if ($errosJuridicos !== [] || $produto === null || !LegalComplianceService::canOperate($produto)) {
            $this->flash('Registro bloqueado pela validação jurídica: ' . implode(' ', $errosJuridicos), 'danger');
            $this->redirect('/renegociacoes/novo?emprestimo_id=' . $emprestimoId);
        }

        $valorNovo = MathService::roundMoney((float) $request->input('valor_novo', 0));
        $parcelas = (int) $request->input('parcelas', 0);
        $novoVencimento = trim((string) $request->input('novo_vencimento', ''));
        $acordo = trim((string) $request->input('acordo', ''));
        $errors = [];
        if ($valorNovo <= 0) {
            $errors[] = 'Informe um valor renegociado positivo.';
        }
        if ((float) ($produto['valor_min'] ?? 0) > 0 && $valorNovo < (float) $produto['valor_min']) {
            $errors[] = 'Valor abaixo do mínimo do produto.';
        }
        if ((float) ($produto['valor_max'] ?? 0) > 0 && $valorNovo > (float) $produto['valor_max']) {
            $errors[] = 'Valor acima do máximo do produto.';
        }
        if ($parcelas < (int) ($produto['prazo_min'] ?? 1) || $parcelas > (int) ($produto['prazo_max'] ?? 360)) {
            $errors[] = 'Prazo fora dos limites do produto.';
        }
        if (!$this->dataValida($novoVencimento)) {
            $errors[] = 'Informe um primeiro vencimento válido.';
        }
        if ($acordo === '') {
            $errors[] = 'Descreva o acordo da renegociação.';
        }
        if ($errors !== []) {
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect('/renegociacoes/novo?emprestimo_id=' . $emprestimoId);
        }

        $numero = 'REN-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $taxa = (float) ($produto['taxa_mensal'] ?? $emprestimo['taxa_mensal']);
        Database::query(
            'INSERT INTO renegociacoes (numero, cliente_id, emprestimo_id, valor_original, valor_novo,
             parcelas, taxa, novo_vencimento, acordo, status, usuario_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $numero,
                (int) $emprestimo['cliente_id'],
                $emprestimoId,
                MathService::roundMoney((float) $emprestimo['valor_aprovado']),
                $valorNovo,
                $parcelas,
                $taxa,
                $novoVencimento,
                mb_substr($acordo, 0, 2000),
                'PENDENTE',
                Auth::id(),
            ]
        );
        $id = (int) Database::pdo()->lastInsertId();
        Audit::registrar('criar', 'renegociacoes', 'renegociacoes', $id, [
            'numero' => $numero,
            'emprestimo_id' => $emprestimoId,
            'valor_novo' => $valorNovo,
        ]);
        $this->flash('Renegociação ' . $numero . ' registrada e aguardando aprovação.');
        $this->redirect('/renegociacoes/' . $id);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('renegociacoes', 'ver');
        $renegociacao = Database::fetch(
            'SELECT r.*, e.numero AS emprestimo_numero, c.nome AS cliente_nome, u.nome AS usuario_nome
             FROM renegociacoes r
             JOIN emprestimos e ON e.id = r.emprestimo_id
             JOIN clientes c ON c.id = r.cliente_id
             LEFT JOIN usuarios u ON u.id = r.usuario_id
             WHERE r.id = ?',
            [$id]
        );
        if (!$renegociacao) {
            $this->flash('Renegociação não encontrada.', 'danger');
            $this->redirect('/renegociacoes');
        }
        $emprestimo = $this->findEmprestimo((int) $renegociacao['emprestimo_id']);
        $produto = $emprestimo !== null ? $this->produtoDoEmprestimo($emprestimo) : null;
        $errosJuridicos = $produto !== null
            ? LegalComplianceService::validateProduct($produto)
            : ['Produto do empréstimo não localizado.'];
        $plano = null;
        if ($errosJuridicos === [] && $emprestimo !== null && $produto !== null) {
            try {
                $plano = $this->calcularPlano($renegociacao, $emprestimo, $produto);
            } catch (\Throwable $e) {
                $errosJuridicos[] = 'Não foi possível calcular o plano: ' . $e->getMessage();
            }
        }
        $aditivos = Database::fetchAll(
            'SELECT a.*, co.numero AS contrato_numero
             FROM aditivos a
             JOIN contratos co ON co.id = a.contrato_id
             WHERE co.emprestimo_id = ? ORDER BY a.id DESC',
            [(int) $renegociacao['emprestimo_id']]
        );
        $this->view('admin/renegociacoes/show', [
            'titulo' => 'Renegociação ' . $renegociacao['numero'],
            'renegociacao' => $renegociacao,
            'emprestimo' => $emprestimo ?? [],
            'plano' => $plano,
            'errosJuridicos' => $errosJuridicos,
            'aditivos' => $aditivos,
        ]);
    }

    public function aprovar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('renegociacoes', 'aprovar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/renegociacoes/' . $id);
        }
        $renegociacao = Database::fetch('SELECT * FROM renegociacoes WHERE id = ?', [$id]);
        if (!$renegociacao || $renegociacao['status'] !== 'PENDENTE') {
            $this->flash('Renegociação não está pendente de aprovação.', 'danger');
            $this->redirect('/renegociacoes');
        }
        $emprestimo = $this->findEmprestimo((int) $renegociacao['emprestimo_id']);
        $produto = $emprestimo !== null ? $this->produtoDoEmprestimo($emprestimo) : null;
        $errosJuridicos = $produto !== null
            ? LegalComplianceService::validateProduct($produto)
            : ['Produto do empréstimo não localizado.'];
        if ($errosJuridicos !== [] || $produto === null || !LegalComplianceService::canOperate($produto)) {
            $this->flash('Aprovação bloqueada pela validação jurídica: ' . implode(' ', $errosJuridicos), 'danger');
            $this->redirect('/renegociacoes/' . $id);
        }
        $plano = $this->calcularPlano($renegociacao, $emprestimo, $produto);
        $taxa = (float) $renegociacao['taxa'];
        $descricao = 'Renegociação ' . $renegociacao['numero'] . ': valor ' . money($plano['base'])
            . ', ' . (int) $renegociacao['parcelas'] . ' parcelas de ' . money($plano['parcela'])
            . ', 1º vencimento ' . data_br((string) $renegociacao['novo_vencimento'])
            . ', taxa mensal ' . number_format($taxa, 2, ',', '.') . '%.';

        $resultado = Database::transaction(function () use ($id, $renegociacao, $emprestimo, $plano, $descricao): array {
            Database::query(
                "UPDATE parcelas SET situacao = 'CANCELADA', updated_at = NOW(),
                 observacoes = CONCAT_WS(' | ', COALESCE(observacoes, ''), ?)
                 WHERE emprestimo_id = ? AND situacao IN ('PENDENTE','A_VENCER','VENCIDA','PARCIAL')",
                ['Cancelada pela renegociação ' . $renegociacao['numero'], (int) $emprestimo['id']]
            );
            $numeroBase = (int) Database::scalar(
                'SELECT COALESCE(MAX(numero), 0) FROM parcelas WHERE emprestimo_id = ?',
                [(int) $emprestimo['id']]
            );
            foreach ($plano['tabela'] as $parcela) {
                Database::query(
                    'INSERT INTO parcelas (emprestimo_id, numero, vencimento, valor_principal, valor_juros,
                     valor_parcela, situacao, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                    [
                        (int) $emprestimo['id'],
                        $numeroBase + (int) $parcela['numero'],
                        $parcela['vencimento'],
                        $parcela['principal'],
                        $parcela['juros'],
                        $parcela['valor'],
                        'A_VENCER',
                    ]
                );
            }
            Database::query(
                "UPDATE emprestimos SET valor_aprovado = ?, parcelas = ?, valor_parcela = ?,
                 valor_juros = ?, total_a_pagar = ?, primeiro_vencimento = ?, status = 'RENEGOCIADO', updated_at = NOW()
                 WHERE id = ?",
                [
                    MathService::roundMoney((float) $plano['base']),
                    (int) $renegociacao['parcelas'],
                    MathService::roundMoney((float) $plano['parcela']),
                    MathService::roundMoney((float) $plano['juros_total']),
                    MathService::roundMoney((float) $plano['total']),
                    (string) $renegociacao['novo_vencimento'],
                    (int) $emprestimo['id'],
                ]
            );
            Database::query("UPDATE renegociacoes SET status = 'APROVADA' WHERE id = ?", [$id]);

            $contrato = Database::fetch(
                "SELECT id FROM contratos WHERE emprestimo_id = ? AND status <> 'CANCELADO' ORDER BY id DESC LIMIT 1",
                [(int) $emprestimo['id']]
            );
            $aditivoId = null;
            if ($contrato !== null) {
                Database::query(
                    'INSERT INTO aditivos (contrato_id, descricao, conteudo, created_at) VALUES (?, ?, ?, NOW())',
                    [(int) $contrato['id'], mb_substr($descricao, 0, 2000), $this->conteudoAditivo($renegociacao, $plano)]
                );
                $aditivoId = (int) Database::pdo()->lastInsertId();
            }
            return ['aditivo_id' => $aditivoId];
        });

        Audit::registrar('aprovar', 'renegociacoes', 'renegociacoes', $id, [
            'numero' => $renegociacao['numero'],
            'emprestimo_id' => (int) $emprestimo['id'],
            'parcelas' => (int) $renegociacao['parcelas'],
            'valor_novo' => MathService::roundMoney((float) $plano['base']),
            'aditivo_id' => $resultado['aditivo_id'],
        ]);
        $mensagem = 'Renegociação aprovada: parcelas substituídas e empréstimo atualizado.';
        if ($resultado['aditivo_id'] !== null) {
            $mensagem .= ' Aditivo registrado no contrato.';
        }
        $this->flash($mensagem);
        $this->redirect('/renegociacoes/' . $id);
    }

    public function reprovar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('renegociacoes', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/renegociacoes/' . $id);
        }
        $renegociacao = Database::fetch('SELECT * FROM renegociacoes WHERE id = ?', [$id]);
        if (!$renegociacao || $renegociacao['status'] !== 'PENDENTE') {
            $this->flash('Renegociação não está pendente de aprovação.', 'danger');
            $this->redirect('/renegociacoes');
        }
        $justificativa = trim((string) $request->input('justificativa', ''));
        if ($justificativa === '') {
            $this->flash('Informe a justificativa da reprovação.', 'danger');
            $this->redirect('/renegociacoes/' . $id);
        }
        $acordo = trim((string) ($renegociacao['acordo'] ?? ''));
        $acordo .= ($acordo !== '' ? "\n" : '') . 'Reprovação: ' . mb_substr($justificativa, 0, 1000);
        Database::query("UPDATE renegociacoes SET status = 'CANCELADA', acordo = ? WHERE id = ?", [$acordo, $id]);
        Audit::registrar('editar', 'renegociacoes', 'renegociacoes', $id, [
            'numero' => $renegociacao['numero'],
            'status' => 'CANCELADA',
            'justificativa' => $justificativa,
        ]);
        $this->flash('Renegociação reprovada.');
        $this->redirect('/renegociacoes/' . $id);
    }

    private function findEmprestimo(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        return Database::fetch(
            'SELECT e.*, c.nome AS cliente_nome
             FROM emprestimos e JOIN clientes c ON c.id = e.cliente_id WHERE e.id = ?',
            [$id]
        );
    }

    private function produtoDoEmprestimo(array $emprestimo): ?array
    {
        if (empty($emprestimo['produto_id'])) {
            return null;
        }
        return Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ?', [(int) $emprestimo['produto_id']]);
    }

    private function calcularPlano(array $renegociacao, array $emprestimo, array $produto): array
    {
        return AmortizationService::simulate(
            MathService::roundMoney((float) $renegociacao['valor_novo']),
            (float) ($renegociacao['taxa'] ?? $produto['taxa_mensal'] ?? $emprestimo['taxa_mensal']),
            max(1, (int) $renegociacao['parcelas']),
            (string) ($produto['metodo'] ?? $emprestimo['metodo'] ?? 'PRICE'),
            (string) ($emprestimo['frequencia'] ?? 'MENSAL'),
            0,
            (string) $renegociacao['novo_vencimento']
        );
    }

    private function conteudoAditivo(array $renegociacao, array $plano): string
    {
        $linhas = [
            'Renegociação ' . $renegociacao['numero'],
            'Valor renegociado: ' . money($plano['base']),
            'Quantidade de parcelas: ' . (int) $renegociacao['parcelas'],
            'Valor da parcela: ' . money($plano['parcela']),
            'Primeiro vencimento: ' . data_br((string) $renegociacao['novo_vencimento']),
            'Total a pagar: ' . money($plano['total']),
            'Juros totais: ' . money($plano['juros_total']),
        ];
        foreach ($plano['tabela'] as $parcela) {
            $linhas[] = sprintf(
                '%02d — %s — %s (principal %s / juros %s)',
                (int) $parcela['numero'],
                data_br((string) $parcela['vencimento']),
                money($parcela['valor']),
                money($parcela['principal']),
                money($parcela['juros'])
            );
        }
        return mb_substr(implode("\n", $linhas), 0, 4000000);
    }

    private function dataValida(string $data): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $partes)) {
            return false;
        }
        return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
    }
}
