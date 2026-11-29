<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\AmortizationService;
use App\Services\DocumentValidator;
use App\Services\LegalComplianceService;
use App\Services\MathService;

final class CreditController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'ver');
        $status = (string) $request->input('status', '');
        $origem = strtoupper((string) $request->input('origem', ''));
        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'APROVADA', 'REPROVADA'], true)) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        if (in_array($origem, ['SITE', 'INTERNO'], true)) {
            $where[] = 's.origem = ?';
            $params[] = $origem;
        }
        $rows = Database::fetchAll(
            'SELECT s.*, c.codigo AS cliente_codigo, p.nome AS produto_nome,
                    (SELECT COUNT(*) FROM analises_credito a WHERE a.solicitacao_id = s.id) AS analises
             FROM solicitacoes s
             LEFT JOIN clientes c ON c.id = s.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = s.produto_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id DESC',
            $params
        );
        $this->view('admin/credito/solicitacoes', [
            'titulo' => 'Solicitações de crédito',
            'rows' => $rows,
            'status' => $status,
            'origem' => $origem,
        ]);
    }

    public function analises(Request $request): void
    {
        $this->denyIfMissing('analise', 'ver');
        $rows = Database::fetchAll(
            'SELECT a.*, s.protocolo, s.nome AS cliente_nome, u.nome AS analista_nome
             FROM analises_credito a JOIN solicitacoes s ON s.id = a.solicitacao_id
             LEFT JOIN usuarios u ON u.id = a.analista_id ORDER BY a.id DESC'
        );
        $this->view('admin/credito/analises', ['titulo' => 'Análises de crédito', 'rows' => $rows]);
    }

    public function form(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'criar');
        $clientes = Database::fetchAll(
            'SELECT c.id, c.codigo, c.nome, c.tipo, c.cpf_cnpj,
                    COALESCE(pf.renda_mensal, pj.faturamento_mensal, 0) AS renda_faturamento
             FROM clientes c
             LEFT JOIN clientes_pf pf ON pf.cliente_id = c.id
             LEFT JOIN clientes_pj pj ON pj.cliente_id = c.id
             WHERE c.status = ? ORDER BY c.nome',
            ['ativo']
        );
        $produtos = Database::fetchAll('SELECT * FROM produtos_emprestimo WHERE ativo = 1 ORDER BY nome');
        $this->view('admin/credito/solicitacao_form', [
            'titulo' => 'Nova solicitação de crédito',
            'clientes' => $clientes,
            'produtos' => $produtos,
            'clienteId' => (int) $request->input('cliente_id', 0),
        ]);
    }

    public function salvar(Request $request): void
    {
        $this->denyIfMissing('solicitacoes', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/solicitacoes');
        }
        $clienteId = (int) $request->input('cliente_id', 0);
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$clienteId]);
        if (!$cliente) {
            $this->flash('Selecione um cliente ativo.', 'danger');
            $this->redirect('/solicitacoes/novo');
        }
        $produtoId = (int) $request->input('produto_id', 0);
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ? AND ativo = 1', [$produtoId]);
        $valor = MathService::roundMoney((float) $request->input('valor_solicitado', 0));
        $renda = MathService::roundMoney((float) $request->input('renda_faturamento', 0));
        $errors = [];
        if (!$produto) $errors[] = 'Produto inválido ou inativo.';
        if ($valor <= 0) $errors[] = 'Informe um valor solicitado positivo.';
        if ($renda < 0) $errors[] = 'Renda/faturamento não pode ser negativo.';
        if ($produto && (float) ($produto['valor_min'] ?? 0) > 0 && $valor < (float) $produto['valor_min']) $errors[] = 'Valor abaixo do mínimo do produto.';
        if ($produto && (float) ($produto['valor_max'] ?? 0) > 0 && $valor > (float) $produto['valor_max']) $errors[] = 'Valor acima do máximo do produto.';
        if ($produto && !in_array((string) $produto['tipo_cliente'], [$cliente['tipo'], 'AMBOS'], true)) $errors[] = 'Produto não disponível para este tipo de cliente.';
        if (!$produto || !LegalComplianceService::canOperate($produto)) {
            $errosJuridicos = $produto ? LegalComplianceService::validateProduct($produto) : [];
            $errors[] = 'Produto sem validação jurídica concluída: ' . ($errosJuridicos === [] ? 'marque a validação no cadastro do produto.' : implode(' ', $errosJuridicos));
        }
        if ($errors !== []) {
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect('/solicitacoes/novo?cliente_id=' . $clienteId);
        }

        $protocolo = 'SOL-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        Database::query(
            'INSERT INTO solicitacoes (protocolo, cliente_id, produto_id, tipo_cliente, nome, cpf_cnpj, email, telefone, valor_solicitado, finalidade, renda_faturamento, origem, status, observacoes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $protocolo, $clienteId, $produtoId, $cliente['tipo'], $cliente['nome'], $cliente['cpf_cnpj'],
                $cliente['email'], $cliente['telefone'], $valor,
                mb_substr(trim((string) $request->input('finalidade', '')), 0, 255),
                $renda, 'INTERNO', 'NOVA', trim((string) $request->input('observacoes', '')),
            ]
        );
        $id = (int) Database::pdo()->lastInsertId();
        Audit::registrar('criar', 'solicitacoes', 'solicitacoes', $id, ['protocolo' => $protocolo]);
        $this->flash('Solicitação ' . $protocolo . ' registrada.');
        $this->redirect('/solicitacoes/' . $id);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('solicitacoes', 'ver');
        $solicitacao = Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [$id]);
        if (!$solicitacao) {
            $this->flash('Solicitação não encontrada.', 'danger');
            $this->redirect('/solicitacoes');
        }
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ?', [$solicitacao['produto_id']]);
        $analises = Database::fetchAll('SELECT a.*, u.nome AS analista_nome FROM analises_credito a LEFT JOIN usuarios u ON u.id = a.analista_id WHERE a.solicitacao_id = ? ORDER BY a.id DESC', [$id]);
        $emprestimos = Database::fetchAll('SELECT * FROM emprestimos WHERE solicitacao_id = ? ORDER BY id DESC', [$id]);
        $analiseAprovada = null;
        foreach ($analises as $analise) {
            if ($analise['decisao'] === 'APROVADA') {
                $analiseAprovada = $analise;
                break;
            }
        }
        $podeGerarEmprestimo = $solicitacao['status'] === 'APROVADA';
        foreach ($emprestimos as $emprestimo) {
            if ($emprestimo['status'] !== 'CANCELADO') {
                $podeGerarEmprestimo = false;
                break;
            }
        }
        $simulacao = null;
        if ($request->method() === 'POST' && $this->validateCsrf($request)) {
            $valor = MathService::roundMoney((float) $request->input('valor_simular', $solicitacao['valor_solicitado']));
            $parcelas = max(1, min(360, (int) $request->input('parcelas', (int) ($analiseAprovada['prazo_aprovado'] ?? ($produto['prazo_max'] ?? 12)))));
            $metodo = strtoupper((string) $request->input('metodo', $produto['metodo'] ?? 'PRICE'));
            $jurosAdicionais = max(0.0, min(100.0, (float) $request->input('juros_adicionais', $analiseAprovada['taxa_mensal_adicional'] ?? 0)));
            if ($produto) {
                $taxaMensal = (float) $produto['taxa_mensal'] + $jurosAdicionais;
                $erros = LegalComplianceService::validateProduct($this->produtoComTaxa($produto, $taxaMensal));
                if ($erros !== []) {
                    $this->flash('Simulação bloqueada: ' . implode(' ', $erros), 'danger');
                } else {
                    $simulacao = AmortizationService::simulate(
                        $valor,
                        $taxaMensal,
                        $parcelas,
                        $metodo,
                        'MENSAL',
                        (int) ($produto['carencia_max'] ?? 0)
                    );
                    $simulacao['entrada'] = [
                        'valor' => $valor,
                        'parcelas' => $parcelas,
                        'metodo' => $metodo,
                        'juros_adicionais' => $jurosAdicionais,
                        'taxa_mensal' => $taxaMensal,
                    ];
                }
            }
        }
        $this->view('admin/credito/solicitacao_show', [
            'titulo' => 'Solicitação ' . $solicitacao['protocolo'],
            'solicitacao' => $solicitacao,
            'produto' => $produto ?? [],
            'analises' => $analises,
            'analiseAprovada' => $analiseAprovada,
            'emprestimos' => $emprestimos,
            'podeGerarEmprestimo' => $podeGerarEmprestimo,
            'simulacao' => $simulacao,
        ]);
    }

    public function analisar(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('analise', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $solicitacao = Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [$id]);
        if (!$solicitacao || in_array($solicitacao['status'], ['APROVADA', 'REPROVADA'], true)) {
            $this->flash('Solicitação não disponível para análise.', 'danger');
            $this->redirect('/solicitacoes');
        }
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ?', [$solicitacao['produto_id']]);
        $decisao = (string) $request->input('decisao', 'PENDENTE');
        if (!in_array($decisao, ['PENDENTE', 'APROVADA', 'REPROVADA', 'DOCUMENTOS'], true)) {
            $decisao = 'PENDENTE';
        }
        $valorAprovado = MathService::roundMoney((float) $request->input('valor_aprovado', $solicitacao['valor_solicitado']));
        $prazoAprovado = max(1, min(360, (int) $request->input('prazo_aprovado', (int) ($produto['prazo_max'] ?? 12))));
        $risco = in_array((string) $request->input('risco', 'MEDIO'), ['BAIXO', 'MEDIO', 'ALTO'], true) ? (string) $request->input('risco') : 'MEDIO';

        if ($decisao === 'APROVADA') {
            if (!$produto || !LegalComplianceService::canOperate($produto)) {
                $erros = $produto ? LegalComplianceService::validateProduct($produto) : ['Produto não localizado.'];
                $this->flash('Aprovação bloqueada pela validação jurídica: ' . implode(' ', $erros), 'danger');
                $this->redirect('/solicitacoes/' . $id);
            }
            if ($valorAprovado <= 0 || (float) ($produto['valor_min'] ?? 0) > $valorAprovado || ((float) ($produto['valor_max'] ?? 0) > 0 && $valorAprovado > (float) $produto['valor_max'])) {
                $this->flash('Valor aprovado fora dos limites do produto.', 'danger');
                $this->redirect('/solicitacoes/' . $id);
            }
            if ($prazoAprovado < (int) ($produto['prazo_min'] ?? 1) || $prazoAprovado > (int) ($produto['prazo_max'] ?? 360)) {
                $this->flash('Prazo aprovado fora dos limites do produto.', 'danger');
                $this->redirect('/solicitacoes/' . $id);
            }
            $renda = (float) ($request->input('capacidade_pagamento', $solicitacao['renda_faturamento']));
            if ($renda > 0) {
                $parcela = AmortizationService::simulate($valorAprovado, (float) $produto['taxa_mensal'], $prazoAprovado, (string) $produto['metodo'])['parcela'];
                $comprometimento = $parcela / $renda;
                $limiteConfig = (float) config('limite_comprometimento_renda', '30');
                $limite = $limiteConfig > 1 ? $limiteConfig / 100 : $limiteConfig;
                if ($comprometimento > $limite) {
                    $this->flash('Comprometimento de renda acima do limite parametrizado (' . number_format($limite * 100, 1) . '%).', 'danger');
                    $this->redirect('/solicitacoes/' . $id);
                }
            }
        }

        $analiseId = Database::transaction(function () use ($id, $request, $decisao, $produto, $valorAprovado, $prazoAprovado, $risco): int {
            Database::query(
                'INSERT INTO analises_credito (solicitacao_id, analista_id, capacidade_pagamento, comprometimento_renda, historico_operacoes, documentacao, risco, parecer, decisao, justificativa, valor_aprovado, prazo_aprovado, nivel_autorizacao, decidido_por, decidido_em, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $id, Auth::id(),
                    MathService::roundMoney((float) $request->input('capacidade_pagamento', 0)),
                    (float) $request->input('comprometimento_renda', 0),
                    trim((string) $request->input('historico_operacoes', '')),
                    trim((string) $request->input('documentacao', '')),
                    $risco,
                    trim((string) $request->input('parecer', '')),
                    $decisao,
                    trim((string) $request->input('justificativa', '')),
                    $decisao === 'APROVADA' ? $valorAprovado : null,
                    $decisao === 'APROVADA' ? $prazoAprovado : null,
                    $valorAprovado >= 10000 ? 2 : 1,
                    $decisao === 'PENDENTE' ? null : Auth::id(),
                    $decisao === 'PENDENTE' ? null : date('Y-m-d H:i:s'),
                ]
            );
            $analiseId = (int) Database::pdo()->lastInsertId();
            $statusMap = ['APROVADA' => 'APROVADA', 'REPROVADA' => 'REPROVADA', 'DOCUMENTOS' => 'DOCUMENTOS', 'PENDENTE' => 'EM_ANALISE'];
            Database::query('UPDATE solicitacoes SET status = ?, updated_at = NOW() WHERE id = ?', [$statusMap[$decisao], $id]);
            return $analiseId;
        });

        Audit::registrar('analisar', 'analise', 'analises_credito', $analiseId, ['solicitacao_id' => $id, 'decisao' => $decisao]);
        $this->flash($decisao === 'APROVADA' ? 'Análise aprovada. Gere o contrato/empréstimo na aba da solicitação.' : 'Análise registrada: ' . mb_strtolower($decisao) . '.');
        $this->redirect('/solicitacoes/' . $id);
    }

    public function ajustarParcelasJuros(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('analise', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $solicitacao = Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [$id]);
        if (!$solicitacao || $solicitacao['status'] !== 'APROVADA') {
            $this->flash('Solicitação aprovada não localizada.', 'danger');
            $this->redirect('/solicitacoes');
        }
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ?', [$solicitacao['produto_id']]);
        $analise = Database::fetch('SELECT * FROM analises_credito WHERE solicitacao_id = ? AND decisao = ? ORDER BY id DESC LIMIT 1', [$id, 'APROVADA']);
        if (!$produto || !$analise) {
            $this->flash('Análise aprovada não localizada para ajuste.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $parcelas = (int) $request->input('parcelas', 0);
        $minimo = max(1, (int) ($produto['prazo_min'] ?? 1));
        $maximo = min(360, (int) ($produto['prazo_max'] ?? 360));
        if ($parcelas < $minimo || $parcelas > $maximo) {
            $this->flash('Quantidade de parcelas fora dos limites do produto (' . $minimo . ' a ' . $maximo . ').', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $juros = MathService::roundMoney(max(0.0, min(100.0, (float) $request->input('juros_adicionais', 0))));
        $taxaMensal = (float) $produto['taxa_mensal'] + $juros;
        $erros = LegalComplianceService::validateProduct($this->produtoComTaxa($produto, $taxaMensal));
        if ($erros !== []) {
            $this->flash('Ajuste bloqueado pela validação jurídica: ' . implode(' ', $erros), 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $nota = 'Ajuste: ' . $parcelas . ' parcelas e ' . number_format($juros, 2, ',', '.') . '% de juros adicionais ao mês.';
        $justificativa = trim((string) ($analise['justificativa'] ?? ''));
        if ($justificativa === '' || !str_contains($justificativa, $nota)) {
            $justificativa = $justificativa === '' ? $nota : $justificativa . ' | ' . $nota;
        }
        Database::query(
            'UPDATE analises_credito SET prazo_aprovado = ?, taxa_mensal_adicional = ?, justificativa = ?, updated_at = NOW() WHERE id = ?',
            [$parcelas, $juros, $justificativa, (int) $analise['id']]
        );
        Audit::registrar('editar', 'analise', 'analises_credito', (int) $analise['id'], [
            'solicitacao_id' => $id,
            'parcelas' => $parcelas,
            'juros_adicionais' => $juros,
        ]);
        $this->flash('Parcelas e juros ajustados. Gere o empréstimo para aplicar os novos parâmetros.');
        $this->redirect('/solicitacoes/' . $id);
    }

    /** @param array<string,mixed> $solicitacao @param array<string,mixed> $produto @return array<string,mixed>|null */
    private function garantirAnaliseAprovada(array $solicitacao, array $produto): ?array
    {
        $valor = MathService::roundMoney((float) $solicitacao['valor_solicitado']);
        $prazo = max((int) ($produto['prazo_min'] ?? 1), min((int) ($produto['prazo_max'] ?? 12), 360));
        if ($valor <= 0 || (float) ($produto['valor_min'] ?? 0) > $valor || ((float) ($produto['valor_max'] ?? 0) > 0 && $valor > (float) $produto['valor_max'])) {
            return null;
        }
        $analise = Database::fetch('SELECT * FROM analises_credito WHERE solicitacao_id = ? AND decisao = ? ORDER BY id DESC LIMIT 1', [(int) $solicitacao['id'], 'APROVADA']);
        $justificativa = 'Aprovação registrada automaticamente na geração do empréstimo.';
        if ($analise !== null) {
            Database::query(
                'UPDATE analises_credito SET valor_aprovado = ?, prazo_aprovado = ?, decisao = ?, justificativa = ?, decidido_por = ?, decidido_em = ?, updated_at = NOW() WHERE id = ?',
                [$valor, $prazo, 'APROVADA', $justificativa, Auth::id(), date('Y-m-d H:i:s'), (int) $analise['id']]
            );
            $analiseId = (int) $analise['id'];
        } else {
            Database::query(
                'INSERT INTO analises_credito (solicitacao_id, analista_id, capacidade_pagamento, comprometimento_renda, risco, parecer, decisao, justificativa, valor_aprovado, prazo_aprovado, nivel_autorizacao, decidido_por, decidido_em, created_at)
                 VALUES (?, ?, ?, 0, "MEDIO", ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    (int) $solicitacao['id'], Auth::id(), MathService::roundMoney((float) ($solicitacao['renda_faturamento'] ?? 0)),
                    'Aprovado na geração do empréstimo.', 'APROVADA', $justificativa, $valor, $prazo,
                    $valor >= 10000 ? 2 : 1, Auth::id(), date('Y-m-d H:i:s'),
                ]
            );
            $analiseId = (int) Database::pdo()->lastInsertId();
        }
        Audit::registrar('aprovar', 'analise', 'analises_credito', $analiseId, ['solicitacao_id' => (int) $solicitacao['id'], 'origem' => 'geracao_emprestimo']);
        return Database::fetch('SELECT * FROM analises_credito WHERE id = ?', [$analiseId]);
    }

    private function garantirClienteParaSolicitacao(array $solicitacao): int
    {
        if (!empty($solicitacao['cliente_id'])) {
            return (int) $solicitacao['cliente_id'];
        }

        $documento = DocumentValidator::onlyDigits((string) ($solicitacao['cpf_cnpj'] ?? ''));
        $documentoOriginal = trim((string) ($solicitacao['cpf_cnpj'] ?? ''));
        $existente = null;
        if ($documento !== '') {
            $existente = Database::fetch(
                'SELECT id FROM clientes WHERE cpf_cnpj IN (?, ?) LIMIT 1',
                [$documento, $documentoOriginal]
            );
        }

        if ($existente !== null) {
            $clienteId = (int) $existente['id'];
            Database::query(
                'UPDATE solicitacoes SET cliente_id = ?, updated_at = NOW() WHERE id = ? AND cliente_id IS NULL',
                [$clienteId, (int) $solicitacao['id']]
            );
            Audit::registrar('editar', 'solicitacoes', 'solicitacoes', (int) $solicitacao['id'], ['cliente_id' => $clienteId, 'origem' => 'geracao_emprestimo']);
            return $clienteId;
        }

        $tipo = in_array((string) ($solicitacao['tipo_cliente'] ?? ''), ['PF', 'PJ'], true)
            ? (string) $solicitacao['tipo_cliente']
            : 'PF';
        $nome = trim((string) ($solicitacao['nome'] ?? ''));
        $documento = $documento !== '' ? $documento : $documentoOriginal;
        if ($nome === '' || $documento === '') {
            throw new \RuntimeException('Não foi possível identificar o cliente da solicitação para gerar o empréstimo.');
        }

        $aceite = null;
        if (preg_match('/Aceite LGPD registrado em (\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', (string) ($solicitacao['observacoes'] ?? ''), $correspondencia) === 1) {
            $aceite = $correspondencia[1];
        }
        $observacoes = 'Cliente criado automaticamente na geração do empréstimo a partir da solicitação ' . (string) ($solicitacao['protocolo'] ?? '');
        if (!empty($solicitacao['finalidade'])) {
            $observacoes .= ' | Finalidade: ' . (string) $solicitacao['finalidade'];
        }

        $clienteId = Database::transaction(function () use ($tipo, $nome, $documento, $solicitacao, $aceite, $observacoes): int {
            Database::query(
                'INSERT INTO clientes (tipo, codigo, nome, cpf_cnpj, email, telefone, status, observacoes, consentimento_lgpd, consentimento_at, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $tipo,
                    'CLI-' . strtoupper(bin2hex(random_bytes(4))),
                    $nome,
                    $documento,
                    !empty($solicitacao['email']) ? mb_strtolower((string) $solicitacao['email']) : null,
                    !empty($solicitacao['telefone']) ? (string) $solicitacao['telefone'] : null,
                    'ativo',
                    $observacoes,
                    $aceite !== null ? 1 : 0,
                    $aceite,
                    Auth::id(),
                ]
            );
            $id = (int) Database::pdo()->lastInsertId();
            if ($tipo === 'PF') {
                Database::query(
                    'INSERT INTO clientes_pf (cliente_id, nome_completo, renda_mensal) VALUES (?, ?, ?)',
                    [$id, $nome, (float) ($solicitacao['renda_faturamento'] ?? 0)]
                );
            } else {
                Database::query(
                    'INSERT INTO clientes_pj (cliente_id, razao_social, faturamento_mensal) VALUES (?, ?, ?)',
                    [$id, $nome, (float) ($solicitacao['renda_faturamento'] ?? 0)]
                );
            }
            if ($aceite !== null) {
                Database::query(
                    'INSERT INTO consentimentos_lgpd (cliente_id, titular_nome, titular_documento, finalidade, consentido, origem, created_at)
                     VALUES (?, ?, ?, ?, 1, ?, ?)',
                    [$id, $nome, $documento, 'Cadastro, análise de crédito e gestão contratual', 'site', $aceite]
                );
            }
            Database::query(
                'UPDATE solicitacoes SET cliente_id = ?, updated_at = NOW() WHERE id = ? AND cliente_id IS NULL',
                [$id, (int) $solicitacao['id']]
            );
            return $id;
        });

        Audit::registrar('criar', 'clientes', 'clientes', $clienteId, ['solicitacao_id' => (int) $solicitacao['id'], 'origem' => 'geracao_emprestimo']);
        return $clienteId;
    }

    public function converterEmprestimo(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('emprestimos', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $solicitacao = Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [$id]);
        if (!$solicitacao || $solicitacao['status'] !== 'APROVADA') {
            $this->flash('Solicitação não está aprovada.', 'danger');
            $this->redirect('/solicitacoes');
        }
        if ((int) Database::scalar("SELECT COUNT(*) FROM emprestimos WHERE solicitacao_id = ? AND status <> 'CANCELADO'", [$id]) > 0) {
            $this->flash('Esta solicitação já possui empréstimo ativo.', 'warning');
            $this->redirect('/solicitacoes/' . $id);
        }
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ?', [$solicitacao['produto_id']]);
        if (!$produto || !LegalComplianceService::canOperate($produto)) {
            $this->flash('Conversão bloqueada: produto sem validação jurídica ativa.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $analise = Database::fetch('SELECT * FROM analises_credito WHERE solicitacao_id = ? AND decisao = ? ORDER BY id DESC LIMIT 1', [$id, 'APROVADA']);
        if (!$analise || (float) $analise['valor_aprovado'] <= 0 || (int) $analise['prazo_aprovado'] < 1) {
            $analise = $this->garantirAnaliseAprovada($solicitacao, $produto);
            if ($analise === null) {
                $this->flash('Análise aprovada sem valor/prazo válidos.', 'danger');
                $this->redirect('/solicitacoes/' . $id);
            }
        }

        $valor = MathService::roundMoney((float) $analise['valor_aprovado']);
        $parcelas = (int) $analise['prazo_aprovado'];
        $taxaMensal = MathService::roundMoney((float) $produto['taxa_mensal'] + (float) ($analise['taxa_mensal_adicional'] ?? 0));
        $produtoAjustado = $this->produtoComTaxa($produto, $taxaMensal);
        $erros = LegalComplianceService::validateProduct($produtoAjustado);
        if ($erros !== []) {
            $this->flash('Geração bloqueada pela validação jurídica: ' . implode(' ', $erros), 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $taxaAnual = MathService::roundMoney((float) ($produtoAjustado['taxa_anual'] ?? 0));
        $liberacao = date('Y-m-d');
        $primeiro = date('Y-m-d', strtotime('+1 month'));
        $simulacao = AmortizationService::simulate($valor, $taxaMensal, $parcelas, (string) $produto['metodo'], 'MENSAL', 0, $primeiro);
        $clienteId = $this->garantirClienteParaSolicitacao($solicitacao);

        $emprestimoId = Database::transaction(function () use ($clienteId, $solicitacao, $produto, $valor, $parcelas, $taxaMensal, $taxaAnual, $liberacao, $primeiro, $simulacao): int {
            $numero = 'EMP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
            Database::query(
                'INSERT INTO emprestimos (numero, cliente_id, solicitacao_id, produto_id, tipo_cliente, valor_solicitado, valor_aprovado, taxa_mensal, taxa_anual, metodo, parcelas, frequencia, data_liberacao, primeiro_vencimento, carencia_dias, valor_parcela, valor_juros, total_a_pagar, status, aprovado_por, aprovado_em, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $numero, $clienteId, $solicitacao['id'], $produto['id'], $solicitacao['tipo_cliente'],
                    $solicitacao['valor_solicitado'], $valor, $taxaMensal, $taxaAnual, $produto['metodo'], $parcelas,
                    'MENSAL', $liberacao, $primeiro, 0, $simulacao['parcela'], MathService::roundMoney((float) $simulacao['juros_total']), $simulacao['total'], 'LIBERADO', Auth::id(), date('Y-m-d H:i:s'),
                ]
            );
            $emprestimoId = (int) Database::pdo()->lastInsertId();
            foreach ($simulacao['tabela'] as $parcela) {
                Database::query(
                    'INSERT INTO parcelas (emprestimo_id, numero, vencimento, valor_principal, valor_juros, valor_parcela, situacao, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                    [$emprestimoId, $parcela['numero'], $parcela['vencimento'], $parcela['principal'], $parcela['juros'], $parcela['valor'], 'A_VENCER']
                );
            }
            return $emprestimoId;
        });

        Audit::registrar('criar', 'emprestimos', 'emprestimos', $emprestimoId, ['solicitacao_id' => $id, 'parcelas' => $parcelas]);
        $this->flash('Empréstimo e parcelas gerados com sucesso.');
        $this->redirect('/emprestimos/' . $emprestimoId);
    }

    public function atualizarStatus(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('solicitacoes', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $status = (string) $request->input('status', 'EM_ANALISE');
        if (!in_array($status, ['NOVA', 'EM_ANALISE', 'DOCUMENTOS', 'REPROVADA', 'APROVADA'], true)) {
            $status = 'EM_ANALISE';
        }
        if ($status === 'APROVADA') {
            $aprovada = (int) Database::scalar("SELECT COUNT(*) FROM analises_credito WHERE solicitacao_id = ? AND decisao = 'APROVADA'", [$id]);
            if (!can('analise', 'aprovar') || $aprovada === 0) {
                $this->flash('Aprovação requer análise de crédito aprovada e permissão de analista.', 'danger');
                $this->redirect('/solicitacoes/' . $id);
            }
        }
        Database::query('UPDATE solicitacoes SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
        Audit::registrar('editar', 'solicitacoes', 'solicitacoes', $id, ['status' => $status]);
        $this->flash('Status atualizado.');
        $this->redirect('/solicitacoes/' . $id);
    }

    public function confirmarExclusao(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('solicitacoes', 'excluir');
        $solicitacao = Database::fetch(
            'SELECT s.*, c.codigo AS cliente_codigo, p.nome AS produto_nome
             FROM solicitacoes s
             LEFT JOIN clientes c ON c.id = s.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = s.produto_id
             WHERE s.id = ?',
            [$id]
        );
        if ($solicitacao === null) {
            $this->flash('Solicitação não encontrada.', 'danger');
            $this->redirect('/solicitacoes');
        }
        $this->view('admin/credito/confirmar_exclusao', [
            'titulo' => 'Excluir solicitação de crédito',
            'solicitacao' => $solicitacao,
            'vinculos' => $this->vinculosSolicitacao($id),
        ]);
    }

    public function excluir(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('solicitacoes', 'excluir');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/solicitacoes/' . $id);
        }
        $solicitacao = Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [$id]);
        if ($solicitacao === null) {
            $this->flash('Solicitação não encontrada.', 'danger');
            $this->redirect('/solicitacoes');
        }
        $vinculos = $this->vinculosSolicitacao($id);
        if (($vinculos['preservados']['emprestimos'] ?? 0) > 0 && !$request->has('confirmar_vinculo')) {
            $this->flash('Confirme o vínculo com empréstimos existentes antes de excluir.', 'danger');
            $this->redirect('/solicitacoes/' . $id . '/confirmar-exclusao');
        }

        Database::transaction(function () use ($id, $solicitacao): void {
            $analises = Database::fetchAll('SELECT id, decisao, valor_aprovado, prazo_aprovado FROM analises_credito WHERE solicitacao_id = ?', [$id]);
            foreach ($analises as $analise) {
                Audit::registrar('excluir', 'analise', 'analises_credito', (int) $analise['id'], [
                    'motivo' => 'exclusão da solicitação ' . $solicitacao['protocolo'],
                    'decisao' => $analise['decisao'],
                    'valor_aprovado' => $analise['valor_aprovado'],
                    'prazo_aprovado' => $analise['prazo_aprovado'],
                ]);
            }
            $emprestimos = Database::fetchAll('SELECT id, numero FROM emprestimos WHERE solicitacao_id = ?', [$id]);
            foreach ($emprestimos as $emprestimo) {
                Audit::registrar('editar', 'emprestimos', 'emprestimos', (int) $emprestimo['id'], [
                    'motivo' => 'exclusão da solicitação ' . $solicitacao['protocolo'],
                    'solicitacao_id' => null,
                    'numero' => $emprestimo['numero'],
                ]);
            }
            Database::query('DELETE FROM solicitacoes WHERE id = ?', [$id]);
        });

        Audit::registrar('excluir', 'solicitacoes', 'solicitacoes', $id, [
            'protocolo' => $solicitacao['protocolo'],
            'origem' => $solicitacao['origem'],
            'vinculos' => $vinculos,
        ]);
        $this->flash('Solicitação ' . $solicitacao['protocolo'] . ' excluída.' . $this->resumoExclusao($vinculos));
        $this->redirect('/solicitacoes');
    }

    /** @return array{removidos:array<string,int>,preservados:array<string,int>} */
    private function vinculosSolicitacao(int $id): array
    {
        return [
            'removidos' => [
                'analises de crédito' => (int) Database::scalar('SELECT COUNT(*) FROM analises_credito WHERE solicitacao_id = ?', [$id]),
            ],
            'preservados' => [
                'emprestimos' => (int) Database::scalar('SELECT COUNT(*) FROM emprestimos WHERE solicitacao_id = ?', [$id]),
                'parcelas' => (int) Database::scalar('SELECT COUNT(*) FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE solicitacao_id = ?)', [$id]),
                'contratos' => (int) Database::scalar('SELECT COUNT(*) FROM contratos WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE solicitacao_id = ?)', [$id]),
                'pagamentos' => (int) Database::scalar('SELECT COUNT(*) FROM pagamentos WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE solicitacao_id = ?)', [$id]),
            ],
        ];
    }

    /** @param array{removidos:array<string,int>,preservados:array<string,int>} $vinculos */
    private function resumoExclusao(array $vinculos): string
    {
        $removidos = [];
        foreach ($vinculos['removidos'] as $rotulo => $quantidade) {
            if ($quantidade > 0) {
                $removidos[] = $quantidade . ' ' . $rotulo;
            }
        }
        if ($removidos === []) {
            return '';
        }
        return ' Também foram excluídos: ' . implode(', ', $removidos) . '.';
    }

    private function produtoComTaxa(array $produto, float $taxaMensal): array
    {
        $produto['taxa_mensal'] = MathService::roundMoney($taxaMensal);
        $produto['taxa_anual'] = MathService::roundMoney((pow(1 + $taxaMensal / 100, 12) - 1) * 100);
        return $produto;
    }
}
