<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class AuditoriaController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('auditoria', 'ver');
        $where = ['1=1'];
        $params = [];
        $modulo = (string) $request->input('modulo', '');
        $acao = (string) $request->input('acao', '');
        if ($modulo !== '') { $where[] = 'a.modulo = ?'; $params[] = $modulo; }
        if ($acao !== '') { $where[] = 'a.acao = ?'; $params[] = $acao; }
        $logs = Database::fetchAll('SELECT a.*, u.nome AS usuario_nome FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC LIMIT 300', $params);
        $sensiveis = Database::fetchAll('SELECT s.*, u.nome AS usuario_nome, c.nome AS cliente_nome FROM acessos_sensiveis s LEFT JOIN usuarios u ON u.id = s.usuario_id LEFT JOIN clientes c ON c.id = s.cliente_id ORDER BY s.id DESC LIMIT 200');
        $modulos = Database::fetchAll('SELECT DISTINCT modulo FROM auditoria ORDER BY modulo');
        $acoes = Database::fetchAll('SELECT DISTINCT acao FROM auditoria ORDER BY acao');
        $this->view('admin/auditoria/index', ['titulo' => 'Auditoria e LGPD', 'logs' => $logs, 'sensiveis' => $sensiveis, 'modulos' => $modulos, 'acoes' => $acoes, 'modulo' => $modulo, 'acao' => $acao]);
    }
}
