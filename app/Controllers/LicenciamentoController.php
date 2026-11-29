<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\LicenseService;
use DateTimeImmutable;

final class LicenciamentoController extends Controller
{
    private const STATUS = ['PENDENTE', 'ATIVA', 'SUSPENSA', 'EXPIRADA'];

    public function index(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'ver');
        $licenca = Database::fetch('SELECT * FROM licencas ORDER BY id DESC LIMIT 1');
        $licencas = Database::fetchAll('SELECT id, chave, proprietario, empresa_licenciada, status, data_vencimento FROM licencas ORDER BY id DESC');
        $historico = Database::fetchAll(
            'SELECT h.*, u.nome AS usuario_nome FROM historico_licencas h LEFT JOIN usuarios u ON u.id = h.usuario_id WHERE h.licenca_id = ? ORDER BY h.id DESC',
            [$licenca['id'] ?? 0]
        );
        $validacao = LicenseService::validate();
        $this->view('admin/licenciamento/index', [
            'titulo' => 'Licenciamento',
            'licenca' => $licenca ?? [],
            'licencas' => $licencas,
            'historico' => $historico,
            'validacao' => $validacao,
            'statuses' => self::STATUS,
            'novaChave' => LicenseService::generateKey(),
            'novoInstallationId' => LicenseService::generateInstallationId(),
        ]);
    }

    public function criar(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/licenciamento');
        }

        [$dados, $erros] = $this->formData($request, null);
        if ($erros !== []) {
            $this->flash(implode(' ', $erros), 'danger');
            $this->redirect('/licenciamento');
        }

        try {
            $dados['assinatura'] = LicenseService::signLicense($dados);
            Database::query(
                'INSERT INTO licencas (proprietario, empresa_licenciada, cnpj, chave, installation_id, data_ativacao,
                 data_vencimento, dias_contratados, status, assinatura, email_suporte, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $dados['proprietario'], $dados['empresa_licenciada'], $dados['cnpj'], $dados['chave'],
                    $dados['installation_id'], $dados['data_ativacao'], $dados['data_vencimento'],
                    $dados['dias_contratados'], $dados['status'], $dados['assinatura'], $dados['email_suporte'],
                ]
            );
            $id = (int) Database::pdo()->lastInsertId();
            LicenseService::history($id, 'emissao', 'Licença emitida pelo painel');
            Audit::registrar('criar', 'licenciamento', 'licencas', $id, ['chave' => $dados['chave']]);
            $this->flash('Licença emitida: ' . $dados['chave'] . '.');
            $this->redirect('/licenciamento/' . $id . '/editar');
        } catch (\Throwable $e) {
            $this->flash('Falha ao emitir licença: ' . $e->getMessage(), 'danger');
        }

        $this->redirect('/licenciamento');
    }

    public function editar(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'editar');
        $licenca = $this->find((int) $request->param('id', 0));
        if ($licenca === null) {
            $this->flash('Licença não encontrada.', 'danger');
            $this->redirect('/licenciamento');
        }

        $this->view('admin/licenciamento/edit', [
            'titulo' => 'Editar licença ' . $licenca['chave'],
            'licenca' => $this->toInput($licenca),
            'statuses' => self::STATUS,
            'validacao' => LicenseService::validate(),
        ]);
    }

    public function salvar(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/licenciamento');
        }

        $id = (int) $request->param('id', 0);
        $licenca = $this->find($id);
        if ($licenca === null) {
            $this->flash('Licença não encontrada.', 'danger');
            $this->redirect('/licenciamento');
        }

        [$dados, $erros] = $this->formData($request, $licenca);
        if ($erros !== []) {
            $this->flash(implode(' ', $erros), 'danger');
            $this->redirect('/licenciamento/' . $id . '/editar');
        }

        try {
            $dados['assinatura'] = LicenseService::signLicense($dados);
            Database::updateTable('licencas', $id, $dados);
            LicenseService::history($id, 'edicao', 'Dados da licença alterados pelo painel');
            Audit::registrar('editar', 'licenciamento', 'licencas', $id, ['chave' => $dados['chave']]);
            $this->flash('Licença ' . $dados['chave'] . ' salva.');
        } catch (\Throwable $e) {
            $this->flash('Falha ao salvar licença: ' . $e->getMessage(), 'danger');
        }

        $this->redirect('/licenciamento/' . $id . '/editar');
    }

    public function gerarChaves(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/licenciamento');
        }

        $id = (int) $request->param('id', 0);
        $licenca = $this->find($id);
        if ($licenca === null) {
            $this->flash('Licença não encontrada.', 'danger');
            $this->redirect('/licenciamento');
        }

        try {
            do {
                $chave = LicenseService::generateKey();
                $installationId = LicenseService::generateInstallationId();
                $duplicada = Database::fetch(
                    'SELECT id FROM licencas WHERE (chave = ? OR installation_id = ?) AND id <> ?',
                    [$chave, $installationId, $id]
                );
            } while ($duplicada !== null);

            $novo = array_merge($licenca, ['chave' => $chave, 'installation_id' => $installationId]);
            Database::updateTable('licencas', $id, [
                'chave' => $chave,
                'installation_id' => $installationId,
                'assinatura' => LicenseService::signLicense($novo),
            ]);
            LicenseService::history($id, 'chaves', 'Chave e Installation ID regenerados');
            Audit::registrar('editar', 'licenciamento', 'licencas', $id, ['acao' => 'gerar_chaves']);
            $this->flash('Nova chave e novo Installation ID gerados: ' . $chave . '.');
        } catch (\Throwable $e) {
            $this->flash('Falha ao gerar chaves: ' . $e->getMessage(), 'danger');
        }

        $this->redirect('/licenciamento/' . $id . '/editar');
    }

    public function assinar(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/licenciamento');
        }

        $id = (int) $request->param('id', 0);
        $licenca = $this->find($id);
        if ($licenca === null) {
            $this->flash('Licença não encontrada.', 'danger');
            $this->redirect('/licenciamento');
        }

        try {
            Database::updateTable('licencas', $id, ['assinatura' => LicenseService::signLicense($licenca)]);
            LicenseService::history($id, 'assinatura', 'Assinatura digital regenerada');
            Audit::registrar('editar', 'licenciamento', 'licencas', $id, ['acao' => 'assinar']);
            $this->flash('Assinatura digital regenerada.');
        } catch (\Throwable $e) {
            $this->flash('Falha ao gerar assinatura: ' . $e->getMessage(), 'danger');
        }

        $this->redirect('/licenciamento/' . $id . '/editar');
    }

    public function excluir(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'excluir');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/licenciamento');
        }

        $id = (int) $request->param('id', 0);
        $licenca = $this->find($id);
        if ($licenca === null) {
            $this->flash('Licença não encontrada.', 'danger');
            $this->redirect('/licenciamento');
        }

        Database::query('DELETE FROM licencas WHERE id = ?', [$id]);
        Audit::registrar('excluir', 'licenciamento', 'licencas', $id, ['chave' => $licenca['chave']]);
        $this->flash('Licença ' . $licenca['chave'] . ' excluída.');
        $this->redirect('/licenciamento');
    }

    public function acao(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/licenciamento');
        }
        $id = (int) $request->input('id', 0);
        $action = in_array((string) $request->input('acao', ''), ['suspender', 'reativar', 'prorrogar', 'renovar'], true) ? (string) $request->input('acao') : '';
        $dias = max(0, min(3650, (int) $request->input('dias', 0)));
        if ($action === '') {
            $this->flash('Ação inválida.', 'danger');
            $this->redirect('/licenciamento');
        }
        if (in_array($action, ['prorrogar', 'renovar'], true) && $dias < 1) {
            $this->flash('Informe a quantidade de dias.', 'danger');
            $this->redirect('/licenciamento');
        }
        try {
            LicenseService::changeStatus($id, $action, $dias);
            Audit::registrar('editar', 'licenciamento', 'licencas', $id, ['acao' => $action, 'dias' => $dias]);
            $this->flash('Licença atualizada: ' . $action . '.');
        } catch (\Throwable $e) {
            $this->flash('Falha ao atualizar licença: ' . $e->getMessage(), 'danger');
        }
        $this->redirect('/licenciamento');
    }

    private function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = Database::fetch('SELECT * FROM licencas WHERE id = ?', [$id]);

        return $row ?: null;
    }

    private function formData(Request $request, ?array $current): array
    {
        $dados = [
            'proprietario' => mb_substr(trim((string) $request->input('proprietario', '')), 0, 180),
            'empresa_licenciada' => mb_substr(trim((string) $request->input('empresa_licenciada', '')), 0, 180),
            'cnpj' => mb_substr(trim((string) $request->input('cnpj', '')), 0, 20),
            'chave' => strtoupper(trim((string) $request->input('chave', ''))),
            'installation_id' => trim((string) $request->input('installation_id', '')),
            'data_ativacao' => $this->toDatetime((string) $request->input('data_ativacao', '')),
            'data_vencimento' => $this->toDatetime((string) $request->input('data_vencimento', '')),
            'dias_contratados' => (int) $request->input('dias_contratados', 0),
            'status' => strtoupper(trim((string) $request->input('status', 'PENDENTE'))),
            'email_suporte' => mb_strtolower(trim((string) $request->input('email_suporte', ''))),
        ];

        $erros = [];
        if (mb_strlen($dados['proprietario']) < 3) $erros[] = 'Informe o proprietário.';
        if (mb_strlen($dados['empresa_licenciada']) < 2) $erros[] = 'Informe a empresa licenciada.';
        if ($dados['cnpj'] !== '' && mb_strlen($dados['cnpj']) > 20) $erros[] = 'CNPJ inválido.';
        if (!preg_match('/^ERP-[A-F0-9]{4}(-[A-F0-9]{4}){3}$/', $dados['chave'])) $erros[] = 'Chave inválida.';
        if (!preg_match('/^[a-f0-9]{20}$/i', $dados['installation_id'])) $erros[] = 'Installation ID inválido.';
        if ($dados['data_ativacao'] === null || $dados['data_vencimento'] === null) $erros[] = 'Datas inválidas.';
        if ($dados['data_ativacao'] !== null && $dados['data_vencimento'] !== null && $dados['data_vencimento'] <= $dados['data_ativacao']) $erros[] = 'O vencimento deve ser posterior à ativação.';
        if ($dados['dias_contratados'] < 1 || $dados['dias_contratados'] > 3650) $erros[] = 'Dias contratados inválidos.';
        if (!in_array($dados['status'], self::STATUS, true)) $erros[] = 'Status inválido.';
        if ($dados['email_suporte'] !== '' && !filter_var($dados['email_suporte'], FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail de suporte inválido.';

        $duplicada = Database::fetch(
            'SELECT id FROM licencas WHERE (chave = ? OR installation_id = ?) AND id <> ?',
            [$dados['chave'], $dados['installation_id'], $current['id'] ?? 0]
        );
        if ($duplicada !== null) $erros[] = 'Chave ou Installation ID já cadastrado.';

        return [$dados, $erros];
    }

    private function toDatetime(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value);
        if ($date === false) {
            $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);
        }
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function toInput(array $row): array
    {
        foreach (['data_ativacao', 'data_vencimento'] as $campo) {
            $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($row[$campo] ?? ''));
            $row[$campo . '_input'] = $date !== false ? $date->format('Y-m-d\TH:i') : '';
        }

        return $row;
    }
}
