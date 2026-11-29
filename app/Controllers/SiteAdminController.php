<?php

declare(strict_types=1);

namespace App\Controllers;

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
}
