<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\AmortizationService;
use App\Services\DocumentValidator;
use App\Services\LegalComplianceService;
use App\Services\MailService;
use App\Services\MathService;

final class SiteController extends Controller
{
    public function home(Request $request): void
    {
        $configSite = $this->configSite();
        $this->view('site/home', [
            'titulo' => $configSite['site_titulo'],
            'configSite' => $configSite,
            'banners' => Database::fetchAll('SELECT * FROM banners WHERE ativo = 1 ORDER BY ordem, id'),
            'produtos' => $this->produtos(),
            'noticias' => Database::fetchAll('SELECT * FROM noticias WHERE publicada = 1 ORDER BY COALESCE(publicada_em, created_at) DESC LIMIT 6'),
            'depoimentos' => Database::fetchAll('SELECT * FROM depoimentos WHERE ativo = 1 AND autorizado = 1 ORDER BY ordem, id LIMIT 12'),
            'faq' => Database::fetchAll('SELECT * FROM perguntas_frequentes WHERE ativo = 1 ORDER BY ordem, id'),
            'menu' => Database::fetchAll('SELECT * FROM menu_site WHERE ativo = 1 ORDER BY ordem, id'),
            'simulacao' => null,
        ], 'site');
    }

    public function pagina(Request $request): void
    {
        $configSite = $this->configSite();
        $slug = (string) $request->param('slug', '');
        $pagina = Database::fetch('SELECT * FROM paginas_site WHERE slug = ? AND ativo = 1', [$slug]);
        if (!$pagina) {
            http_response_code(404);
            $this->view('site/404', ['titulo' => 'Página não encontrada', 'configSite' => $configSite], 'site');
            return;
        }
        $this->view('site/pagina', [
            'titulo' => $pagina['titulo'],
            'configSite' => $configSite,
            'pagina' => $pagina,
            'menu' => Database::fetchAll('SELECT * FROM menu_site WHERE ativo = 1 ORDER BY ordem, id'),
        ], 'site');
    }

    public function noticia(Request $request): void
    {
        $configSite = $this->configSite();
        $slug = (string) $request->param('slug', '');
        $noticia = Database::fetch('SELECT * FROM noticias WHERE slug = ? AND publicada = 1', [$slug]);
        if (!$noticia) {
            http_response_code(404);
            $this->view('site/404', ['titulo' => 'Matéria não encontrada', 'configSite' => $configSite], 'site');
            return;
        }
        $this->view('site/noticia', [
            'titulo' => $noticia['titulo'],
            'configSite' => $configSite,
            'noticia' => $noticia,
            'menu' => Database::fetchAll('SELECT * FROM menu_site WHERE ativo = 1 ORDER BY ordem, id'),
        ], 'site');
    }

    public function simular(Request $request): void
    {
        $configSite = $this->configSite();
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/site');
        }
        $produtoId = (int) $request->input('produto_id', 0);
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ? AND ativo = 1 AND site_ativo = 1', [$produtoId]);
        $valor = MathService::roundMoney((float) $request->input('valor', 0));
        $parcelas = max(1, min(360, (int) $request->input('parcelas', 12)));
        $jurosAdicionais = max(0.0, min(100.0, (float) $request->input('juros_adicionais', 0)));
        $taxaMensal = ($produto ? (float) $produto['taxa_mensal'] : 0.0) + $jurosAdicionais;
        $simulacao = null;
        if ($produto && LegalComplianceService::canOperate($produto)) {
            $erros = [];
            if ((float) ($produto['valor_min'] ?? 0) > 0 && $valor < (float) $produto['valor_min']) $erros[] = 'Valor abaixo do mínimo.';
            if ((float) ($produto['valor_max'] ?? 0) > 0 && $valor > (float) $produto['valor_max']) $erros[] = 'Valor acima do máximo.';
            if ($parcelas < (int) ($produto['prazo_min'] ?? 1) || $parcelas > (int) ($produto['prazo_max'] ?? 360)) $erros[] = 'Prazo fora dos limites.';
            $erros = array_merge($erros, LegalComplianceService::validateProduct($this->produtoComTaxa($produto, $taxaMensal)));
            if ($erros !== []) {
                $this->flash(implode(' ', $erros), 'danger');
            } else {
                $simulacao = AmortizationService::simulate($valor, $taxaMensal, $parcelas, (string) $produto['metodo'], 'MENSAL', 0);
                $simulacao['entrada'] = [
                    'produto' => $produto,
                    'valor' => $valor,
                    'parcelas' => $parcelas,
                    'juros_adicionais' => $jurosAdicionais,
                    'taxa_mensal' => $taxaMensal,
                ];
            }
        } else {
            $this->flash('Simulação indisponível para este produto.', 'danger');
        }
        $this->view('site/home', [
            'titulo' => 'Simulação de crédito',
            'configSite' => $configSite,
            'banners' => Database::fetchAll('SELECT * FROM banners WHERE ativo = 1 ORDER BY ordem, id'),
            'produtos' => $this->produtos(),
            'noticias' => Database::fetchAll('SELECT * FROM noticias WHERE publicada = 1 ORDER BY COALESCE(publicada_em, created_at) DESC LIMIT 6'),
            'depoimentos' => Database::fetchAll('SELECT * FROM depoimentos WHERE ativo = 1 AND autorizado = 1 ORDER BY ordem, id LIMIT 12'),
            'faq' => Database::fetchAll('SELECT * FROM perguntas_frequentes WHERE ativo = 1 ORDER BY ordem, id'),
            'menu' => Database::fetchAll('SELECT * FROM menu_site WHERE ativo = 1 ORDER BY ordem, id'),
            'simulacao' => $simulacao,
        ], 'site');
    }

    public function contato(Request $request): void
    {
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/site');
        }
        $nome = trim((string) $request->input('nome', ''));
        $email = trim((string) $request->input('email', ''));
        $mensagem = trim((string) $request->input('mensagem', ''));
        if (mb_strlen($nome) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($mensagem) < 10) {
            $this->flash('Preencha nome, e-mail válido e mensagem com pelo menos 10 caracteres.', 'danger');
            $this->redirect('/site');
        }
        $assunto = mb_substr(trim((string) $request->input('assunto', 'Contato via site')), 0, 180);
        if ($assunto === '') {
            $assunto = 'Contato via site';
        }
        Database::query(
            'INSERT INTO contatos_site (nome, email, telefone, assunto, mensagem, status, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$nome, mb_strtolower($email), trim((string) $request->input('telefone', '')), $assunto, $mensagem, 'NOVO', $request->ip()]
        );
        Audit::registrar('criar', 'site', 'contatos_site', (int) Database::pdo()->lastInsertId());
        $destinatario = trim((string) config('empresa_email', ''));
        $corpo = '<p><strong>Nome:</strong> ' . e($nome) . '</p>'
            . '<p><strong>E-mail:</strong> ' . e($email) . '</p>'
            . '<p><strong>Telefone:</strong> ' . e(trim((string) $request->input('telefone', ''))) . '</p>'
            . '<p><strong>Assunto:</strong> ' . e($assunto) . '</p>'
            . '<p><strong>Mensagem:</strong> ' . nl2br(e($mensagem)) . '</p>';
        if ($destinatario === '') {
            error_log('Contato do site: empresa_email não configurado.');
        } elseif (!MailService::send($destinatario, 'Contato via site: ' . e($assunto), $corpo)) {
            error_log('Falha ao enviar e-mail de contato do site para ' . $destinatario);
        }
        $this->flash('Mensagem enviada. Retornaremos pelo e-mail informado.');
        $this->redirect('/site');
    }

    public function contratar(Request $request): void
    {
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/site#contratacao');
        }
        if (trim((string) $request->input('website', '')) !== '') {
            $this->redirect('/site');
        }

        $produtoId = (int) $request->input('produto_id', 0);
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ? AND ativo = 1 AND site_ativo = 1', [$produtoId]);
        $documento = DocumentValidator::onlyDigits((string) $request->input('cpf_cnpj', ''));
        $tipoCliente = strtoupper(trim((string) $request->input('tipo_cliente', 'PF')));
        if (strlen($documento) === 14) {
            $tipoCliente = 'PJ';
        } elseif (strlen($documento) === 11) {
            $tipoCliente = 'PF';
        } elseif (!in_array($tipoCliente, ['PF', 'PJ'], true)) {
            $tipoCliente = 'PF';
        }
        $nome = trim((string) $request->input('nome', ''));
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $telefone = trim((string) $request->input('telefone', ''));
        $valor = MathService::roundMoney((float) $request->input('valor_solicitado', 0));
        $parcelas = max(1, min(360, (int) $request->input('parcelas', 12)));
        $renda = MathService::roundMoney((float) $request->input('renda_faturamento', 0));
        $finalidade = mb_substr(trim((string) $request->input('finalidade', '')), 0, 255);
        $mensagem = mb_substr(trim((string) $request->input('mensagem', '')), 0, 1000);
        $aceiteLgpd = (string) $request->input('aceite_lgpd', '') === '1';

        $errors = [];
        if (!$produto || !LegalComplianceService::canOperate($produto)) {
            $errors[] = 'Este produto não está disponível para contratação online.';
        }
        if ($produto && !in_array((string) $produto['tipo_cliente'], [$tipoCliente, 'AMBOS'], true)) {
            $errors[] = 'Produto não disponível para este tipo de cliente.';
        }
        if (mb_strlen($nome) < 3) $errors[] = 'Informe o nome completo.';
        if (!DocumentValidator::validarDocumento($tipoCliente, $documento)) $errors[] = $tipoCliente === 'PJ' ? 'CNPJ inválido. Confira os dígitos.' : 'CPF inválido. Confira os dígitos ou informe um CNPJ com 14 dígitos.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Informe um e-mail válido.';
        if ($telefone !== '' && mb_strlen($telefone) < 8) $errors[] = 'Informe um telefone válido.';
        if ($valor <= 0) $errors[] = 'Informe o valor desejado.';
        if ($renda < 0) $errors[] = 'A renda não pode ser negativa.';
        if (mb_strlen($finalidade) < 5) $errors[] = 'Descreva a finalidade do crédito.';
        if (!$aceiteLgpd) $errors[] = 'É necessário aceitar o tratamento dos dados conforme a LGPD.';
        if ($produto) {
            if ((float) ($produto['valor_min'] ?? 0) > 0 && $valor < (float) $produto['valor_min']) $errors[] = 'Valor abaixo do mínimo do produto.';
            if ((float) ($produto['valor_max'] ?? 0) > 0 && $valor > (float) $produto['valor_max']) $errors[] = 'Valor acima do máximo do produto.';
            if ($parcelas < (int) ($produto['prazo_min'] ?? 1) || $parcelas > (int) ($produto['prazo_max'] ?? 360)) $errors[] = 'Prazo fora dos limites do produto.';
        }
        if ($errors !== []) {
            $this->flash(implode(' ', $errors), 'danger');
            $this->redirect('/site#contratacao');
        }

        do {
            $protocolo = 'SOL-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Database::fetch('SELECT 1 FROM solicitacoes WHERE protocolo = ?', [$protocolo]));

        $observacoes = 'Contratação online via site. Parcelas desejadas: ' . $parcelas . '.'
            . ($mensagem !== '' ? ' Mensagem: ' . $mensagem : '')
            . ' Aceite LGPD registrado em ' . date('Y-m-d H:i:s') . '.';
        Database::query(
            'INSERT INTO solicitacoes (protocolo, cliente_id, produto_id, tipo_cliente, nome, cpf_cnpj, email, telefone, valor_solicitado, finalidade, renda_faturamento, origem, status, observacoes, created_at)
             VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $protocolo, $produtoId, $tipoCliente, $nome, DocumentValidator::formatar($documento), $email, $telefone,
                $valor, $finalidade, $renda, 'SITE', 'NOVA', $observacoes,
            ]
        );
        $id = (int) Database::pdo()->lastInsertId();
        Audit::registrar('criar', 'solicitacoes', 'solicitacoes', $id, ['protocolo' => $protocolo, 'origem' => 'SITE']);

        $destinatario = trim((string) config('empresa_email', ''));
        if ($destinatario !== '') {
            $corpo = '<p><strong>Protocolo:</strong> ' . e($protocolo) . '</p>'
                . '<p><strong>Nome:</strong> ' . e($nome) . '</p>'
                . '<p><strong>Documento:</strong> ' . e(DocumentValidator::formatar($documento)) . '</p>'
                . '<p><strong>E-mail:</strong> ' . e($email) . '</p>'
                . '<p><strong>Valor solicitado:</strong> ' . e(money($valor)) . '</p>'
                . '<p><strong>Finalidade:</strong> ' . e($finalidade) . '</p>';
            if (!MailService::send($destinatario, 'Nova solicitação de crédito online: ' . $protocolo, $corpo)) {
                error_log('Falha ao enviar e-mail de solicitação online para ' . $destinatario);
            }
        }
        $this->flash('Solicitação ' . $protocolo . ' enviada. Nossa equipe entrará em contato pelo e-mail informado.');
        $this->redirect('/site#contratacao');
    }

    private function produtoComTaxa(array $produto, float $taxaMensal): array
    {
        $produto['taxa_mensal'] = MathService::roundMoney($taxaMensal);
        $produto['taxa_anual'] = MathService::roundMoney((pow(1 + $taxaMensal / 100, 12) - 1) * 100);
        return $produto;
    }

    private function configSite(): array
    {
        $defaults = [
            'site_titulo' => 'ERP Empréstimos',
            'site_descricao' => 'Simule, compare e entenda cada parcela antes de contratar.',
            'site_texto_sobre' => 'Crédito responsável com atendimento próximo, limites claros e condições transparentes.',
            'site_texto_vantagens' => 'Análise ágil | Parcelas previsíveis | Atendimento humano | Contratos claros | Privacidade protegida',
            'site_texto_como_funciona' => '1. Solicite | 2. Envie documentos | 3. Análise de crédito | 4. Assinatura do contrato | 5. Liberação',
            'site_secao_banner' => '1',
            'site_secao_sobre' => '1',
            'site_secao_produtos' => '1',
            'site_secao_simulador' => '1',
            'site_secao_contratacao' => '1',
            'site_secao_vantagens' => '1',
            'site_secao_como_funciona' => '1',
            'site_secao_faq' => '1',
            'site_secao_depoimentos' => '1',
            'site_secao_noticias' => '1',
            'site_secao_contato' => '1',
            'logo_path' => '',
            'favicon_path' => '',
            'aviso_legal' => 'Condições informativas sujeitas a análise de crédito, enquadramento legal e assinatura de contrato.',
            'politica_privacidade' => 'Dados pessoais utilizados apenas para análise e gestão de crédito, conforme a LGPD.',
            'termos_uso' => 'O uso do site não garante aprovação de crédito; as informações fornecidas devem ser verdadeiras.',
        ];
        $config = [];
        foreach ($defaults as $chave => $default) {
            $valor = config($chave, $default);
            $config[$chave] = str_starts_with($chave, 'site_secao_')
                ? filter_var($valor, FILTER_VALIDATE_BOOLEAN)
                : (string) $valor;
        }
        return $config;
    }

    private function produtos(): array
    {
        $produtos = Database::fetchAll('SELECT * FROM produtos_emprestimo WHERE ativo = 1 AND site_ativo = 1 ORDER BY ordem_site, id');
        foreach ($produtos as &$produto) {
            $produto['_simulavel'] = LegalComplianceService::canOperate($produto);
        }
        unset($produto);

        return $produtos;
    }
}
