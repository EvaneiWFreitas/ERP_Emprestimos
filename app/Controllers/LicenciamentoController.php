<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\LicenseService;

final class LicenciamentoController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('licenciamento', 'ver');
        $licenca = Database::fetch('SELECT * FROM licencas ORDER BY id DESC LIMIT 1');
        $historico = Database::fetchAll('SELECT h.*, u.nome AS usuario_nome FROM historico_licencas h LEFT JOIN usuarios u ON u.id = h.usuario_id WHERE h.licenca_id = ? ORDER BY h.id DESC', [$licenca['id'] ?? 0]);
        $validacao = LicenseService::validate();
        $this->view('admin/licenciamento/index', [
            'titulo' => 'Licenciamento',
            'licenca' => $licenca ?? [],
            'historico' => $historico,
            'validacao' => $validacao,
        ]);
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
}
