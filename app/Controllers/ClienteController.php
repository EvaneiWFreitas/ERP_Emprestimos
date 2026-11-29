<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\DocumentValidator;

final class ClienteController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('clientes', 'ver');
        $where = ['1=1'];
        $params = [];
        $tipo = (string) $request->input('tipo', '');
        $status = (string) $request->input('status', '');
        $q = trim((string) $request->input('q', ''));
        if (in_array($tipo, ['PF', 'PJ'], true)) {
            $where[] = 'c.tipo = ?';
            $params[] = $tipo;
        }
        if (in_array($status, ['ativo', 'inativo', 'bloqueado'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(c.nome LIKE ? OR c.cpf_cnpj LIKE ? OR c.codigo LIKE ?)';
            array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
        }

        $rows = Database::fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM emprestimos e WHERE e.cliente_id = c.id) AS emprestimos
             FROM clientes c WHERE ' . implode(' AND ', $where) . ' ORDER BY c.id DESC',
            $params
        );
        $this->view('admin/clientes/list', [
            'titulo' => 'Clientes',
            'rows' => $rows,
            'filtros' => ['tipo' => $tipo, 'status' => $status, 'q' => $q],
        ]);
    }

    public function form(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', $id > 0 ? 'editar' : 'criar');
        $cliente = $id > 0 ? Database::fetch('SELECT * FROM clientes WHERE id = ?', [$id]) : null;
        $pf = $id > 0 ? Database::fetch('SELECT * FROM clientes_pf WHERE cliente_id = ?', [$id]) : null;
        $pj = $id > 0 ? Database::fetch('SELECT * FROM clientes_pj WHERE cliente_id = ?', [$id]) : null;
        if ($id > 0 && !$cliente) {
            $this->flash('Cliente não encontrado.', 'danger');
            $this->redirect('/clientes');
        }

        $solicitacaoId = 0;
        $importado = [];
        if ($id === 0) {
            $solicitacaoId = (int) $request->input('solicitacao_id', 0);
            $solicitacao = $solicitacaoId > 0
                ? Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [$solicitacaoId])
                : null;
            if ($solicitacao) {
                $importado = $this->dadosImportados($solicitacao);
            } else {
                $solicitacaoId = 0;
            }
        }

        $this->view('admin/clientes/form', [
            'titulo' => $id > 0 ? 'Editar cliente' : 'Novo cliente',
            'cliente' => array_merge($importado['cliente'] ?? [], $cliente ?? []),
            'pf' => array_merge($importado['pf'] ?? [], $pf ?? []),
            'pj' => array_merge($importado['pj'] ?? [], $pj ?? []),
            'solicitacaoId' => $solicitacaoId,
        ]);
    }

    public function salvar(Request $request): void
    {
        $id = (int) $request->input('id', 0);
        $this->denyIfMissing('clientes', $id > 0 ? 'editar' : 'criar');
        $solicitacaoId = (int) $request->input('solicitacao_id', 0);
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/clientes');
        }

        $tipo = (string) $request->input('tipo', 'PF');
        $documento = DocumentValidator::onlyDigits((string) $request->input('cpf_cnpj', ''));
        $nome = trim((string) $request->input('nome', ''));
        $email = trim((string) $request->input('email', ''));
        $errors = [];
        if (!in_array($tipo, ['PF', 'PJ'], true)) $errors[] = 'Tipo de cliente inválido.';
        if (mb_strlen($nome) < 3) $errors[] = 'Informe o nome/razão social.';
        if (!DocumentValidator::validarDocumento($tipo, $documento)) $errors[] = $tipo === 'PF' ? 'CPF inválido.' : 'CNPJ inválido.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail inválido.';
        $duplicado = Database::fetch('SELECT id FROM clientes WHERE cpf_cnpj = ? AND id <> ?', [$documento, $id]);
        if ($duplicado) $errors[] = 'CPF/CNPJ já cadastrado.';

        $renda = (float) $request->input('renda_mensal', 0);
        $faturamento = (float) $request->input('faturamento_mensal', 0);
        if ($renda < 0 || $faturamento < 0) $errors[] = 'Valores financeiros não podem ser negativos.';

        if ($errors !== []) {
            set_old($request->all());
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect($id > 0 ? '/clientes/' . $id . '/editar' : '/clientes/novo');
        }

        $dados = [
            'tipo' => $tipo,
            'nome' => $nome,
            'cpf_cnpj' => $documento,
            'email' => $email !== '' ? mb_strtolower($email) : null,
            'telefone' => trim((string) $request->input('telefone', '')),
            'whatsapp' => trim((string) $request->input('whatsapp', '')),
            'cep' => trim((string) $request->input('cep', '')),
            'endereco' => trim((string) $request->input('endereco', '')),
            'numero' => trim((string) $request->input('numero', '')),
            'complemento' => trim((string) $request->input('complemento', '')),
            'bairro' => trim((string) $request->input('bairro', '')),
            'cidade' => trim((string) $request->input('cidade', '')),
            'uf' => strtoupper(substr(trim((string) $request->input('uf', '')), 0, 2)),
            'status' => in_array((string) $request->input('status', 'ativo'), ['ativo', 'inativo', 'bloqueado'], true) ? (string) $request->input('status') : 'ativo',
            'observacoes' => trim((string) $request->input('observacoes', '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $pfData = [
            'nome_completo' => trim((string) $request->input('nome_completo', $nome)),
            'rg' => trim((string) $request->input('rg', '')),
            'nascimento' => $this->dateOrNull((string) $request->input('nascimento', '')),
            'estado_civil' => trim((string) $request->input('estado_civil', '')),
            'profissao' => trim((string) $request->input('profissao', '')),
            'renda_mensal' => $renda,
        ];
        $pjData = [
            'razao_social' => trim((string) $request->input('razao_social', $nome)),
            'nome_fantasia' => trim((string) $request->input('nome_fantasia', '')),
            'inscricao_estadual' => trim((string) $request->input('inscricao_estadual', '')),
            'abertura' => $this->dateOrNull((string) $request->input('abertura', '')),
            'atividade_economica' => trim((string) $request->input('atividade_economica', '')),
            'faturamento_mensal' => $faturamento,
            'representante_nome' => trim((string) $request->input('representante_nome', '')),
            'representante_cpf' => DocumentValidator::onlyDigits((string) $request->input('representante_cpf', '')),
        ];
        if ($tipo === 'PJ' && $pjData['representante_cpf'] !== '' && !DocumentValidator::validarCpf($pjData['representante_cpf'])) {
            $this->flash('CPF do representante legal inválido.', 'danger');
            $this->redirect($id > 0 ? '/clientes/' . $id . '/editar' : '/clientes/novo');
        }

        $consentimento = $request->has('consentimento_lgpd');
        $clienteId = Database::transaction(function () use ($id, $dados, $pfData, $pjData, $tipo, $consentimento, $request): int {
            if ($id > 0) {
                Database::updateTable('clientes', $id, $dados);
                if ($tipo === 'PF') {
                    Database::query('DELETE FROM clientes_pj WHERE cliente_id = ?', [$id]);
                    if (Database::fetch('SELECT cliente_id FROM clientes_pf WHERE cliente_id = ?', [$id])) {
                        Database::updateTable('clientes_pf', $id, $pfData);
                    } else {
                        Database::query('INSERT INTO clientes_pf (cliente_id, ' . implode(', ', array_keys($pfData)) . ') VALUES (' . implode(', ', array_fill(0, count($pfData) + 1, '?')) . ')', array_merge([$id], array_values($pfData)));
                    }
                } else {
                    Database::query('DELETE FROM clientes_pf WHERE cliente_id = ?', [$id]);
                    if (Database::fetch('SELECT cliente_id FROM clientes_pj WHERE cliente_id = ?', [$id])) {
                        Database::updateTable('clientes_pj', $id, $pjData);
                    } else {
                        Database::query('INSERT INTO clientes_pj (cliente_id, ' . implode(', ', array_keys($pjData)) . ') VALUES (' . implode(', ', array_fill(0, count($pjData) + 1, '?')) . ')', array_merge([$id], array_values($pjData)));
                    }
                }
            } else {
                $dados['codigo'] = 'CLI-' . strtoupper(bin2hex(random_bytes(4)));
                $dados['created_by'] = \App\Core\Auth::id();
                $dados['created_at'] = date('Y-m-d H:i:s');
                $columns = implode(', ', array_keys($dados));
                Database::query('INSERT INTO clientes (' . $columns . ') VALUES (' . implode(', ', array_fill(0, count($dados), '?')) . ')', array_values($dados));
                $id = (int) Database::pdo()->lastInsertId();
                if ($tipo === 'PF') {
                    Database::query('INSERT INTO clientes_pf (cliente_id, ' . implode(', ', array_keys($pfData)) . ') VALUES (' . implode(', ', array_fill(0, count($pfData) + 1, '?')) . ')', array_merge([$id], array_values($pfData)));
                } else {
                    Database::query('INSERT INTO clientes_pj (cliente_id, ' . implode(', ', array_keys($pjData)) . ') VALUES (' . implode(', ', array_fill(0, count($pjData) + 1, '?')) . ')', array_merge([$id], array_values($pjData)));
                }
            }

            if ($consentimento) {
                Database::query('UPDATE clientes SET consentimento_lgpd = 1, consentimento_at = COALESCE(consentimento_at, NOW()) WHERE id = ?', [$id]);
                Database::query(
                    'INSERT INTO consentimentos_lgpd (cliente_id, titular_nome, titular_documento, finalidade, consentido, origem, ip, created_at) VALUES (?, ?, ?, ?, 1, ?, ?, NOW())',
                    [$id, $dados['nome'], $dados['cpf_cnpj'], 'Cadastro, análise de crédito e gestão contratual', 'painel', $request->ip()]
                );
            }
            return $id;
        });

        $vinculado = false;
        if ($solicitacaoId > 0 && $id === 0) {
            $vinculado = Database::query(
                'UPDATE solicitacoes SET cliente_id = ?, updated_at = NOW() WHERE id = ? AND cliente_id IS NULL',
                [$clienteId, $solicitacaoId]
            )->rowCount() > 0;
        }

        Audit::registrar($id > 0 ? 'editar' : 'criar', 'clientes', 'clientes', $clienteId, ['tipo' => $tipo, 'solicitacao_id' => $vinculado ? $solicitacaoId : null]);
        clear_old();
        $this->flash($vinculado ? 'Cliente salvo e vinculado à solicitação.' : 'Cliente salvo com sucesso.');
        $this->redirect('/clientes/' . $clienteId);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', 'ver');
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$id]);
        if (!$cliente) {
            $this->flash('Cliente não encontrado.', 'danger');
            $this->redirect('/clientes');
        }
        Audit::acessoSensivel($id, 'consulta_cliente', 'Visualização de dados cadastrais');
        $detalhes = Database::fetch('SELECT * FROM ' . ($cliente['tipo'] === 'PF' ? 'clientes_pf' : 'clientes_pj') . ' WHERE cliente_id = ?', [$id]);
        $documentos = Database::fetchAll('SELECT * FROM documentos_clientes WHERE cliente_id = ? ORDER BY id DESC', [$id]);
        $emprestimos = Database::fetchAll('SELECT * FROM emprestimos WHERE cliente_id = ? ORDER BY id DESC', [$id]);
        $pagamentos = Database::fetchAll('SELECT * FROM pagamentos WHERE cliente_id = ? ORDER BY data_pagamento DESC LIMIT 20', [$id]);
        $consentimentos = Database::fetchAll('SELECT finalidade, consentido, created_at, revogado_em FROM consentimentos_lgpd WHERE cliente_id = ? ORDER BY id DESC', [$id]);

        $this->view('admin/clientes/show', [
            'titulo' => 'Cliente: ' . $cliente['nome'],
            'cliente' => $cliente,
            'detalhes' => $detalhes ?? [],
            'documentos' => $documentos,
            'emprestimos' => $emprestimos,
            'pagamentos' => $pagamentos,
            'consentimentos' => $consentimentos,
        ]);
    }

    public function uploadDocumento(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/clientes/' . $id);
        }
        $file = $request->file('documento');
        $tipo = trim((string) $request->input('tipo_documento', 'Outro'));
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('Selecione um arquivo.', 'danger');
            $this->redirect('/clientes/' . $id);
        }
        if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
            $this->flash('Arquivo muito grande (máximo 10 MB).', 'danger');
            $this->redirect('/clientes/' . $id);
        }
        $info = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $info->file((string) $file['tmp_name']);
        $extensoes = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extensoes[$mime])) {
            $this->flash('Somente PDF, JPG e PNG são aceitos.', 'danger');
            $this->redirect('/clientes/' . $id);
        }
        $nome = bin2hex(random_bytes(12)) . '.' . $extensoes[$mime];
        $destino = ROOT_PATH . 'storage/documents/' . $nome;
        if (!move_uploaded_file((string) $file['tmp_name'], $destino)) {
            $this->flash('Falha ao armazenar documento.', 'danger');
            $this->redirect('/clientes/' . $id);
        }
        Database::query(
            'INSERT INTO documentos_clientes (cliente_id, tipo, nome_original, caminho, mime, tamanho, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$id, mb_substr($tipo, 0, 60), mb_substr(basename((string) $file['name']), 0, 255), $nome, $mime, (int) $file['size'], \App\Core\Auth::id()]
        );
        Audit::acessoSensivel($id, 'upload_documento', $tipo);
        Audit::registrar('upload_documento', 'clientes', 'documentos_clientes', $id);
        $this->flash('Documento anexado com sucesso.');
        $this->redirect('/clientes/' . $id);
    }

    public function downloadDocumento(Request $request): void
    {
        $docId = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', 'ver');
        $doc = Database::fetch('SELECT * FROM documentos_clientes WHERE id = ?', [$docId]);
        if (!$doc) {
            $this->flash('Documento não encontrado.', 'danger');
            $this->redirect('/clientes');
        }
        $file = ROOT_PATH . 'storage/documents/' . basename((string) $doc['caminho']);
        if (!is_file($file)) {
            $this->flash('Arquivo não localizado no servidor.', 'danger');
            $this->redirect('/clientes/' . $doc['cliente_id']);
        }
        Audit::acessoSensivel((int) $doc['cliente_id'], 'download_documento', $doc['tipo']);
        header('Content-Type: ' . $doc['mime']);
        header('Content-Disposition: inline; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $doc['nome_original']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    public function excluirDocumento(Request $request): void
    {
        $docId = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/clientes');
        }
        $doc = Database::fetch('SELECT * FROM documentos_clientes WHERE id = ?', [$docId]);
        if ($doc) {
            $file = ROOT_PATH . 'storage/documents/' . basename((string) $doc['caminho']);
            if (is_file($file)) {
                unlink($file);
            }
            Database::query('DELETE FROM documentos_clientes WHERE id = ?', [$docId]);
            Audit::registrar('excluir', 'clientes', 'documentos_clientes', $docId);
        }
        $this->flash('Documento removido.');
        $this->redirect('/clientes/' . (int) ($doc['cliente_id'] ?? 0));
    }

    public function confirmarExclusao(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', 'excluir');
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$id]);
        if (!$cliente) {
            $this->flash('Cliente não encontrado.', 'danger');
            $this->redirect('/clientes');
        }

        $this->view('admin/clientes/confirmar_exclusao', [
            'titulo' => 'Excluir cliente ' . $cliente['nome'],
            'cliente' => $cliente,
            'vinculos' => $this->vinculos($id),
        ]);
    }

    public function excluir(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('clientes', 'excluir');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/clientes');
        }
        $cliente = Database::fetch('SELECT id, nome FROM clientes WHERE id = ?', [$id]);
        if (!$cliente) {
            $this->flash('Cliente não encontrado.', 'danger');
            $this->redirect('/clientes');
        }

        $vinculos = $this->vinculos($id);
        $arquivos = array_column(
            Database::fetchAll('SELECT caminho FROM documentos_clientes WHERE cliente_id = ?', [$id]),
            'caminho'
        );

        try {
            Database::transaction(function () use ($id): void {
                Database::query(
                    'DELETE FROM estornos WHERE pagamento_id IN (SELECT id FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM aditivos WHERE contrato_id IN (SELECT id FROM contratos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM encargos
                     WHERE parcela_id IN (SELECT id FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))
                        OR pagamento_id IN (SELECT id FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))
                        OR cobranca_id IN (SELECT id FROM cobrancas WHERE cliente_id = ?)',
                    [$id, $id, $id, $id]
                );
                Database::query(
                    'UPDATE movimentacoes_financeiras SET pagamento_id = NULL WHERE pagamento_id IN (SELECT id FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM cobrancas WHERE cliente_id = ? OR parcela_id IN (SELECT id FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM renegociacoes WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM contratos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)',
                    [$id, $id]
                );
                Database::query(
                    'DELETE FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)',
                    [$id]
                );
                Database::query('DELETE FROM emprestimos WHERE cliente_id = ?', [$id]);
                Database::query(
                    'DELETE FROM analises_credito WHERE solicitacao_id IN (SELECT id FROM solicitacoes WHERE cliente_id = ?)',
                    [$id]
                );
                Database::query('DELETE FROM solicitacoes WHERE cliente_id = ?', [$id]);
                Database::query('DELETE FROM consentimentos_lgpd WHERE cliente_id = ?', [$id]);
                Database::query('DELETE FROM documentos_clientes WHERE cliente_id = ?', [$id]);
                Database::query('DELETE FROM clientes_pf WHERE cliente_id = ?', [$id]);
                Database::query('DELETE FROM clientes_pj WHERE cliente_id = ?', [$id]);
                Database::query('DELETE FROM clientes WHERE id = ?', [$id]);
            });

            foreach ($arquivos as $caminho) {
                $arquivo = ROOT_PATH . 'storage/documents/' . basename((string) $caminho);
                if (is_file($arquivo)) {
                    unlink($arquivo);
                }
            }

            Audit::registrar('excluir', 'clientes', 'clientes', $id, ['nome' => $cliente['nome'], 'vinculos' => $vinculos]);
            $this->flash('Cliente ' . $cliente['nome'] . ' excluído.' . $this->resumoExclusao($vinculos));
        } catch (\Throwable $e) {
            $this->flash('Não foi possível excluir o cliente: ' . $e->getMessage(), 'danger');
        }
        $this->redirect('/clientes');
    }

    private function dadosImportados(array $solicitacao): array
    {
        $tipo = in_array((string) ($solicitacao['tipo_cliente'] ?? ''), ['PF', 'PJ'], true)
            ? (string) $solicitacao['tipo_cliente']
            : 'PF';
        $observacoes = ['Importado da solicitação ' . ($solicitacao['protocolo'] ?? '')];
        if (!empty($solicitacao['finalidade'])) {
            $observacoes[] = 'Finalidade: ' . $solicitacao['finalidade'];
        }
        if (!empty($solicitacao['observacoes'])) {
            $observacoes[] = 'Mensagem: ' . $solicitacao['observacoes'];
        }

        return [
            'cliente' => [
                'tipo' => $tipo,
                'nome' => (string) ($solicitacao['nome'] ?? ''),
                'cpf_cnpj' => (string) ($solicitacao['cpf_cnpj'] ?? ''),
                'email' => (string) ($solicitacao['email'] ?? ''),
                'telefone' => (string) ($solicitacao['telefone'] ?? ''),
                'status' => 'ativo',
                'observacoes' => implode(' | ', $observacoes),
            ],
            'pf' => $tipo === 'PF'
                ? [
                    'nome_completo' => (string) ($solicitacao['nome'] ?? ''),
                    'renda_mensal' => (float) ($solicitacao['renda_faturamento'] ?? 0),
                ]
                : [],
            'pj' => $tipo === 'PJ'
                ? [
                    'razao_social' => (string) ($solicitacao['nome'] ?? ''),
                    'faturamento_mensal' => (float) ($solicitacao['renda_faturamento'] ?? 0),
                ]
                : [],
        ];
    }

    private function vinculos(int $id): array
    {
        return [
            'emprestimos' => (int) Database::scalar('SELECT COUNT(*) FROM emprestimos WHERE cliente_id = ?', [$id]),
            'parcelas' => (int) Database::scalar('SELECT COUNT(*) FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)', [$id]),
            'pagamentos' => (int) Database::scalar('SELECT COUNT(*) FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)', [$id, $id]),
            'contratos' => (int) Database::scalar('SELECT COUNT(*) FROM contratos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)', [$id, $id]),
            'aditivos' => (int) Database::scalar('SELECT COUNT(*) FROM aditivos WHERE contrato_id IN (SELECT id FROM contratos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))', [$id, $id]),
            'estornos' => (int) Database::scalar('SELECT COUNT(*) FROM estornos WHERE pagamento_id IN (SELECT id FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))', [$id, $id]),
            'encargos' => (int) Database::scalar(
                'SELECT COUNT(*) FROM encargos
                 WHERE parcela_id IN (SELECT id FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))
                    OR pagamento_id IN (SELECT id FROM pagamentos WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))
                    OR cobranca_id IN (SELECT id FROM cobrancas WHERE cliente_id = ?)',
                [$id, $id, $id, $id]
            ),
            'cobrancas' => (int) Database::scalar('SELECT COUNT(*) FROM cobrancas WHERE cliente_id = ? OR parcela_id IN (SELECT id FROM parcelas WHERE emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?))', [$id, $id]),
            'renegociacoes' => (int) Database::scalar('SELECT COUNT(*) FROM renegociacoes WHERE cliente_id = ? OR emprestimo_id IN (SELECT id FROM emprestimos WHERE cliente_id = ?)', [$id, $id]),
            'solicitacoes' => (int) Database::scalar('SELECT COUNT(*) FROM solicitacoes WHERE cliente_id = ?', [$id]),
            'analises de crédito' => (int) Database::scalar('SELECT COUNT(*) FROM analises_credito WHERE solicitacao_id IN (SELECT id FROM solicitacoes WHERE cliente_id = ?)', [$id]),
            'documentos' => (int) Database::scalar('SELECT COUNT(*) FROM documentos_clientes WHERE cliente_id = ?', [$id]),
            'consentimentos LGPD' => (int) Database::scalar('SELECT COUNT(*) FROM consentimentos_lgpd WHERE cliente_id = ?', [$id]),
        ];
    }

    private function resumoExclusao(array $vinculos): string
    {
        $partes = [];
        foreach ($vinculos as $rotulo => $quantidade) {
            if ($quantidade > 0) {
                $partes[] = $quantidade . ' ' . $rotulo;
            }
        }

        return $partes === [] ? '' : ' Também foram excluídos: ' . implode(', ', $partes) . '.';
    }

    private function dateOrNull(string $date): ?string
    {
        $date = trim($date);
        if ($date === '') {
            return null;
        }
        $timestamp = strtotime($date);
        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }
}
