<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

final class SiteAdminController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('site', 'ver');
        $recursos = [
            ['banners', 'Carrossel da home'], ['noticias', 'Notícias'], ['depoimentos', 'Depoimentos'],
            ['perguntas_frequentes', 'Perguntas frequentes'], ['paginas_site', 'Páginas'],
            ['menu_site', 'Menu'], ['contatos_site', 'Contatos recebidos'],
        ];
        $cards = [];
        foreach ($recursos as [$tabela, $label]) {
            $cards[] = [
                'tabela' => $tabela,
                'label' => $label,
                'total' => (int) Database::scalar('SELECT COUNT(*) FROM ' . $tabela),
            ];
        }
        $this->view('admin/site/index', ['titulo' => 'Administração do site', 'cards' => $cards]);
    }

    public function identidade(Request $request): void
    {
        $this->denyIfMissing('site', 'ver');
        $this->view('admin/site/identidade', [
            'titulo' => 'Identidade do site',
            'nomeSistema' => (string) config('site_titulo', config('empresa_nome_fantasia', 'ERP Empréstimos')),
            'logo' => (string) config('logo_path', ''),
            'favicon' => (string) config('favicon_path', ''),
        ]);
    }

    public function salvarIdentidade(Request $request): void
    {
        $this->denyIfMissing('site', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/site-admin/identidade');
        }

        $nome = trim((string) $request->input('nome_sistema', ''));
        $erros = [];
        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) {
            $erros[] = 'Informe o nome do sistema entre 2 e 120 caracteres.';
        }

        [$logo, $erroLogo] = $this->uploadImagem($request, 'logo', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);
        [$favicon, $erroFavicon] = $this->uploadImagem($request, 'favicon', ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico']);
        if ($erroLogo !== null) $erros[] = $erroLogo;
        if ($erroFavicon !== null) $erros[] = $erroFavicon;

        if ($erros !== []) {
            set_old($request->all());
            $this->flash(implode(' ', $erros), 'danger');
            $this->redirect('/site-admin/identidade');
        }

        config_set('site_titulo', $nome, 'site');
        if ($logo !== null || $request->has('remover_logo')) {
            config_set('logo_path', $request->has('remover_logo') ? '' : (string) $logo, 'identidade');
        }
        if ($favicon !== null || $request->has('remover_favicon')) {
            config_set('favicon_path', $request->has('remover_favicon') ? '' : (string) $favicon, 'identidade');
        }
        Audit::registrar('editar', 'site', 'configuracoes', null, ['acao' => 'identidade', 'campos' => ['site_titulo', 'logo_path', 'favicon_path']]);
        clear_old();
        $this->flash('Identidade do site atualizada com sucesso.');
        $this->redirect('/site-admin/identidade');
    }

    /** @param array<string,string> $allowed @return array{0:?string,1:?string} */
    private function uploadImagem(Request $request, string $field, array $allowed): array
    {
        $file = $request->file($field);
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [null, null];
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return [null, 'Imagem muito grande (máximo 2 MB).'];
        }
        $info = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $info->file((string) $file['tmp_name']);
        if (!isset($allowed[$mime])) {
            return [null, 'Formato de imagem não permitido.'];
        }
        $name = 'identidade-' . $field . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], ROOT_PATH . 'public/assets/uploads/' . $name)) {
            return [null, 'Falha ao salvar imagem.'];
        }
        return ['uploads/' . $name, null];
    }
}
