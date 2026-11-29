<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Env;
use App\Core\Request;

final class BackupController extends Controller
{
    private function directory(): string
    {
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public function index(Request $request): void
    {
        $this->denyIfMissing('backup', 'criar');
        $arquivos = [];
        foreach (glob($this->directory() . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $path) {
            $arquivos[] = [
                'nome' => basename($path),
                'bytes' => filesize($path) ?: 0,
                'data' => filemtime($path) ?: 0,
            ];
        }
        usort($arquivos, static fn (array $a, array $b): int => $b['data'] <=> $a['data']);
        $this->view('admin/backup/index', ['titulo' => 'Backups', 'arquivos' => $arquivos]);
    }

    public function criar(Request $request): void
    {
        $this->denyIfMissing('backup', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/backup');
        }
        $dump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        if (!is_file($dump)) {
            $this->flash('mysqldump não foi encontrado em C:\\xampp\\mysql\\bin\\mysqldump.exe.', 'danger');
            $this->redirect('/backup');
        }
        $nome = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
        $destino = $this->directory() . DIRECTORY_SEPARATOR . $nome;
        $args = [
            $dump,
            '--host=' . (string) Env::get('DB_HOST', '127.0.0.1'),
            '--port=' . (string) Env::get('DB_PORT', '3306'),
            '--user=' . (string) Env::get('DB_USER', 'root'),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--events',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            (string) Env::get('DB_NAME', 'erp_emprestimos'),
        ];
        $command = implode(' ', array_map('escapeshellarg', $args));
        $env = $_ENV + $_SERVER;
        $env['MYSQL_PWD'] = (string) Env::get('DB_PASS', '');
        $descriptors = [0 => ['pipe', 'r'], 1 => ['file', $destino, 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($command, $descriptors, $pipes, null, $env);
        if (!is_resource($process)) {
            $this->flash('Não foi possível iniciar o mysqldump.', 'danger');
            $this->redirect('/backup');
        }
        fclose($pipes[0]);
        $erro = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $status = proc_close($process);
        if ($status !== 0 || !is_file($destino) || (filesize($destino) ?: 0) < 100) {
            @unlink($destino);
            error_log('Erro mysqldump: ' . $erro);
            $this->flash('Falha ao gerar backup: ' . trim((string) $erro), 'danger');
            $this->redirect('/backup');
        }
        Audit::registrar('criar', 'backup', 'backups', 0, ['arquivo' => $nome, 'bytes' => filesize($destino)]);
        $this->flash('Backup ' . $nome . ' criado com sucesso.');
        $this->redirect('/backup');
    }

    public function baixar(Request $request): void
    {
        $this->denyIfMissing('backup', 'exportar');
        $nome = basename((string) $request->param('arquivo', ''));
        $path = $this->directory() . DIRECTORY_SEPARATOR . $nome;
        if ($nome === '' || !str_ends_with($nome, '.sql') || !is_file($path)) {
            $this->flash('Backup não encontrado.', 'danger');
            $this->redirect('/backup');
        }
        Audit::registrar('exportar', 'backup', 'backups', 0, ['arquivo' => $nome]);
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    public function excluir(Request $request): void
    {
        $this->denyIfMissing('backup', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/backup');
        }
        $nome = basename((string) $request->param('arquivo', ''));
        $path = $this->directory() . DIRECTORY_SEPARATOR . $nome;
        if ($nome !== '' && str_ends_with($nome, '.sql') && is_file($path)) {
            unlink($path);
            Audit::registrar('editar', 'backup', 'backups', 0, ['acao' => 'excluir', 'arquivo' => $nome]);
            $this->flash('Backup removido.');
        }
        $this->redirect('/backup');
    }
}
