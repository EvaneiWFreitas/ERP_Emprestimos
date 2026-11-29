<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class GenericController extends Controller
{
    /** @return array<string,mixed> */
    private function definition(Request $request): array
    {
        $recurso = (string) $request->param('recurso', '');
        $definitions = require ROOT_PATH . 'config/resources.php';
        $definition = $definitions[$recurso] ?? null;
        if ($definition === null) {
            http_response_code(404);
            $this->view('errors/404', ['titulo' => 'Recurso não encontrado']);
            exit;
        }
        return $definition;
    }

    public function listar(Request $request): void
    {
        $def = $this->definition($request);
        $recurso = (string) $request->param('recurso');
        $this->denyIfMissing($def['modulo'], 'ver');

        $search = trim((string) $request->input('q', ''));
        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $conditions = [];
            foreach (array_slice($def['colunas'], 0, 3) as $column) {
                $conditions[] = "CAST({$column} AS CHAR) LIKE ?";
                $params[] = '%' . $search . '%';
            }
            $where = implode(' OR ', $conditions);
        }

        $rows = Database::fetchAll(
            'SELECT * FROM ' . $def['tabela'] . ' WHERE ' . $where . ' ORDER BY ' . $def['ordem'],
            $params
        );

        $this->view('admin/generic/list', [
            'titulo' => $def['titulo'],
            'recurso' => $recurso,
            'def' => $def,
            'rows' => $rows,
            'search' => $search,
        ]);
    }

    public function formulario(Request $request): void
    {
        $def = $this->definition($request);
        $recurso = (string) $request->param('recurso');
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing($def['modulo'], $id > 0 ? 'editar' : 'criar');
        if (!empty($def['somenteLeitura'])) {
            $this->redirect('/gerenciar/' . $recurso);
        }

        $row = $id > 0 ? Database::fetch('SELECT * FROM ' . $def['tabela'] . ' WHERE id = ?', [$id]) : null;
        if ($id > 0 && !$row) {
            $this->flash('Registro não encontrado.', 'danger');
            $this->redirect('/gerenciar/' . $recurso);
        }

        $this->view('admin/generic/form', [
            'titulo' => ($id > 0 ? 'Editar ' : 'Novo ') . $def['singular'],
            'recurso' => $recurso,
            'def' => $def,
            'row' => $row ?? [],
            'options' => $this->options($def),
        ]);
    }

    /** @return array<string,array<int|string,string>> */
    private function options(array $def): array
    {
        $options = [];
        foreach ($def['campos'] as $field => $config) {
            if (($config['tipo'] ?? '') !== 'select') {
                continue;
            }
            $source = $config['opcoes'] ?? [];
            if (is_string($source) && str_starts_with($source, 'sql:')) {
                $pairs = Database::fetchAll(substr($source, 4));
                $source = [];
                foreach ($pairs as $pair) {
                    $source[array_key_first($pair)] = (string) array_values($pair)[1];
                }
            }
            $options[$field] = $source;
        }
        return $options;
    }

    public function salvar(Request $request): void
    {
        $def = $this->definition($request);
        $recurso = (string) $request->param('recurso');
        $id = (int) $request->input('id', 0);
        $this->denyIfMissing($def['modulo'], $id > 0 ? 'editar' : 'criar');
        if (!empty($def['somenteLeitura'])) {
            $this->redirect('/gerenciar/' . $recurso);
        }
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->back();
        }

        $data = [];
        $errors = [];
        foreach ($def['campos'] as $field => $config) {
            $type = $config['tipo'] ?? 'text';
            if ($type === 'image') {
                $uploaded = $this->handleUpload($request, $field);
                if ($uploaded !== null) {
                    $data[$field] = $uploaded;
                }
                continue;
            }
            if ($type === 'checkbox') {
                $data[$field] = $request->has($field) ? 1 : 0;
                continue;
            }

            $raw = trim((string) $request->input($field, ''));
            if (!empty($config['required']) && $raw === '') {
                $errors[] = "O campo {$config['label']} é obrigatório.";
                continue;
            }
            if ($type === 'select' && $raw !== '') {
                $valid = array_keys($this->options($def)[$field] ?? []);
                if (!in_array($raw, $valid, true)) {
                    $errors[] = "Opção inválida em {$config['label']}.";
                    continue;
                }
            }
            if ($type === 'select' && $raw === '') {
                $data[$field] = null;
            } elseif ($type === 'decimal' || $type === 'number') {
                if ($raw !== '' && !is_numeric($raw)) {
                    $errors[] = "{$config['label']} deve ser numérico.";
                    continue;
                }
                $data[$field] = $raw === '' ? 0 : (float) $raw;
            } elseif ($type === 'date' && $raw !== '') {
                if (!strtotime($raw)) {
                    $errors[] = "Data inválida em {$config['label']}.";
                } else {
                    $data[$field] = date('Y-m-d', strtotime($raw));
                }
            } elseif ($type === 'datetime-local' && $raw !== '') {
                $data[$field] = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $raw)));
            } else {
                if (in_array($field, ['conteudo', 'resposta', 'descricao_site', 'requisitos_site', 'observacoes_juridicas'], true)) {
                    $raw = $this->htmlSeguro($raw);
                }
                $data[$field] = $raw;
            }

            if ($field === 'slug' && $raw === '' && !empty($request->input('titulo'))) {
                $data['slug'] = slugify((string) $request->input('titulo')) . '-' . bin2hex(random_bytes(2));
            }
        }

        if ($errors !== []) {
            set_old($request->all());
            $this->flash(implode(' ', $errors), 'danger');
            $this->back();
        }

        try {
            if ($id > 0) {
                Database::updateTable($def['tabela'], $id, $data);
                Audit::registrar('editar', $def['modulo'], $def['tabela'], $id, ['campos' => array_keys($data)]);
                $this->flash('Registro atualizado com sucesso.');
            } else {
                $newId = Database::query(
                    'INSERT INTO ' . $def['tabela'] . ' (' . implode(', ', array_keys($data)) . ') VALUES (' . implode(', ', array_fill(0, count($data), '?')) . ')',
                    array_values($data)
                )->rowCount() > 0 ? (int) Database::pdo()->lastInsertId() : 0;
                Audit::registrar('criar', $def['modulo'], $def['tabela'], $newId);
                $this->flash('Registro cadastrado com sucesso.');
            }
        } catch (\Throwable $e) {
            error_log('Erro ao salvar recurso: ' . $e->getMessage());
            $this->flash('Não foi possível salvar: ' . $e->getMessage(), 'danger');
            set_old($request->all());
            $this->back();
        }

        clear_old();
        $this->redirect('/gerenciar/' . $recurso);
    }

    public function excluir(Request $request): void
    {
        $def = $this->definition($request);
        $recurso = (string) $request->param('recurso');
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing($def['modulo'], 'excluir');
        if ((!empty($def['somenteLeitura']) && empty($def['podeExcluir'])) || !$this->validateCsrf($request)) {
            $this->flash('Exclusão não autorizada.', 'danger');
            $this->redirect('/gerenciar/' . $recurso);
        }

        try {
            Database::query('DELETE FROM ' . $def['tabela'] . ' WHERE id = ?', [$id]);
            Audit::registrar('excluir', $def['modulo'], $def['tabela'], $id);
            $this->flash('Registro excluído.');
        } catch (\Throwable $e) {
            $this->flash('Não foi possível excluir. Verifique vínculos com outros registros.', 'danger');
        }
        $this->redirect('/gerenciar/' . $recurso);
    }

    private function htmlSeguro(string $html): string
    {
        $permitidas = '<p><br><b><strong><i><em><u><ul><ol><li><a><h1><h2><h3><h4><h5><blockquote><table><thead><tbody><tr><th><td><hr><span>';
        $html = strip_tags($html, $permitidas);
        $html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/(javascript|data):/i', '', $html) ?? '';
        return trim($html);
    }

    private function handleUpload(Request $request, string $field): ?string
    {
        $file = $request->file($field);
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            $this->flash('Imagem muito grande (máximo 5 MB).', 'danger');
            return null;
        }
        $info = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $info->file((string) $file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            $this->flash('Formato de imagem não permitido.', 'danger');
            return null;
        }
        $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $destination = ROOT_PATH . 'public/assets/uploads/' . $name;
        if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
            $this->flash('Falha ao salvar imagem.', 'danger');
            return null;
        }
        return 'uploads/' . $name;
    }
}
