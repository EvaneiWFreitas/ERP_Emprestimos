<?php

declare(strict_types=1);

use App\Controllers\AditivoController;
use App\Controllers\AuditoriaController;
use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\CobrancaController;
use App\Controllers\ClienteController;
use App\Controllers\ContratacaoOnlineController;
use App\Controllers\ContratoController;
use App\Controllers\CreditController;
use App\Controllers\DashboardController;
use App\Controllers\EmprestimoController;
use App\Controllers\FinanceiroController;
use App\Controllers\GenericController;
use App\Controllers\LicenciamentoController;
use App\Controllers\LgpdController;
use App\Controllers\PagamentoController;
use App\Controllers\ParcelaController;
use App\Controllers\RelatorioController;
use App\Controllers\RenegociacaoController;
use App\Controllers\SiteAdminController;
use App\Controllers\SiteController;
use App\Controllers\UsuarioController;
use App\Middleware\AuthMiddleware;
use App\Middleware\LicenseMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GenericPermissionMiddleware;

$router->get('/', [AuthController::class, 'loginForm']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->get('/recuperar', [AuthController::class, 'recuperarForm']);
$router->post('/recuperar', [AuthController::class, 'recuperar'], [CsrfMiddleware::class]);
$router->get('/redefinir/{token}', [AuthController::class, 'redefinirForm']);
$router->post('/redefinir', [AuthController::class, 'redefinir'], [CsrfMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/site', [SiteController::class, 'home']);
$router->get('/site/pagina/{slug}', [SiteController::class, 'pagina']);
$router->get('/site/noticia/{slug}', [SiteController::class, 'noticia']);
$router->post('/site/simular', [SiteController::class, 'simular'], [CsrfMiddleware::class]);
$router->post('/site/contato', [SiteController::class, 'contato'], [CsrfMiddleware::class]);
$router->post('/site/contratar', [SiteController::class, 'contratar'], [CsrfMiddleware::class]);
$router->get('/perfil', [AuthController::class, 'perfil'], [AuthMiddleware::class]);
$router->post('/perfil/senha', [AuthController::class, 'alterarSenha'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);

$router->get('/clientes', [ClienteController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/clientes/novo', [ClienteController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/clientes/{id}/editar', [ClienteController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/clientes/{id}/confirmar-exclusao', [ClienteController::class, 'confirmarExclusao'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/clientes/{id}', [ClienteController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/clientes/salvar', [ClienteController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/clientes/{id}/excluir', [ClienteController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/clientes/{id}/documentos', [ClienteController::class, 'uploadDocumento'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/documentos/{id}/baixar', [ClienteController::class, 'downloadDocumento'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/documentos/{id}/excluir', [ClienteController::class, 'excluirDocumento'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/solicitacoes', [CreditController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/solicitacoes/novo', [CreditController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/solicitacoes/salvar', [CreditController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/solicitacoes/{id}', [CreditController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/solicitacoes/{id}', [CreditController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/solicitacoes/{id}/analisar', [CreditController::class, 'analisar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/solicitacoes/{id}/ajustar-parcelas', [CreditController::class, 'ajustarParcelasJuros'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/solicitacoes/{id}/converter', [CreditController::class, 'converterEmprestimo'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/solicitacoes/{id}/status', [CreditController::class, 'atualizarStatus'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/solicitacoes/{id}/confirmar-exclusao', [CreditController::class, 'confirmarExclusao'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/solicitacoes/{id}/excluir', [CreditController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/contratacoes-online', [ContratacaoOnlineController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/contratacoes-online/{id}/editar', [ContratacaoOnlineController::class, 'edit'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/contratacoes-online/{id}/salvar', [ContratacaoOnlineController::class, 'update'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/contratacoes-online/{id}/excluir', [ContratacaoOnlineController::class, 'destroy'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/contratacoes-online/{id}', [ContratacaoOnlineController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);

$router->get('/emprestimos', [EmprestimoController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/emprestimos/{id}/editar', [EmprestimoController::class, 'edit'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/emprestimos/{id}/confirmar-exclusao', [EmprestimoController::class, 'confirmarExclusao'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/emprestimos/{id}/salvar', [EmprestimoController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/emprestimos/{id}/excluir', [EmprestimoController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/emprestimos/{id}', [EmprestimoController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/emprestimos/{id}/cancelar', [EmprestimoController::class, 'cancelar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/pagamentos', [PagamentoController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/pagamentos/novo', [PagamentoController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/pagamentos/salvar', [PagamentoController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/pagamentos/{id}', [PagamentoController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/pagamentos/{id}/estornar', [PagamentoController::class, 'estornar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/cobrancas', [CobrancaController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/cobrancas/novo', [CobrancaController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/cobrancas/salvar', [CobrancaController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/cobrancas/{id}/promessa', [CobrancaController::class, 'promessa'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/cobrancas/{id}/concluir', [CobrancaController::class, 'concluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/financeiro', [FinanceiroController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/financeiro/pagar', [FinanceiroController::class, 'pagarConta'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/financeiro/transferir', [FinanceiroController::class, 'transferir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/financeiro/despesa', [FinanceiroController::class, 'criarDespesa'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/financeiro/movimentacao', [FinanceiroController::class, 'criarMovimentacao'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/financeiro/conta-pagar', [FinanceiroController::class, 'criarContaPagar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/financeiro/contas-pagar/{id}/cancelar', [FinanceiroController::class, 'cancelarContaPagar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/renegociacoes', [RenegociacaoController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/renegociacoes/novo', [RenegociacaoController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/renegociacoes/salvar', [RenegociacaoController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/renegociacoes/{id}', [RenegociacaoController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/renegociacoes/{id}/aprovar', [RenegociacaoController::class, 'aprovar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/renegociacoes/{id}/reprovar', [RenegociacaoController::class, 'reprovar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/aditivos', [AditivoController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/aditivos/novo', [AditivoController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/aditivos/salvar', [AditivoController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/relatorios', [RelatorioController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/relatorios/exportar', [RelatorioController::class, 'exportar'], [AuthMiddleware::class, LicenseMiddleware::class]);

$router->get('/licenciamento', [LicenciamentoController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/licenciamento/acao', [LicenciamentoController::class, 'acao'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/licenciamento/emitir', [LicenciamentoController::class, 'criar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/licenciamento/{id}/editar', [LicenciamentoController::class, 'editar'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/licenciamento/{id}/salvar', [LicenciamentoController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/licenciamento/{id}/gerar-chaves', [LicenciamentoController::class, 'gerarChaves'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/licenciamento/{id}/assinar', [LicenciamentoController::class, 'assinar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/licenciamento/{id}/excluir', [LicenciamentoController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/auditoria', [AuditoriaController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);

$router->get('/lgpd', [LgpdController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/lgpd/{id}/exportar', [LgpdController::class, 'exportar'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/lgpd/{id}/revogar', [LgpdController::class, 'revogar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/backup', [BackupController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/backup/criar', [BackupController::class, 'criar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/backup/{arquivo}/baixar', [BackupController::class, 'baixar'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/backup/{arquivo}/excluir', [BackupController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/analises', [CreditController::class, 'analises'], [AuthMiddleware::class, LicenseMiddleware::class]);

$router->get('/parcelas', [ParcelaController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/parcelas/{id}/editar', [ParcelaController::class, 'editar'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/parcelas/salvar', [ParcelaController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/parcelas/{id}/cancelar', [ParcelaController::class, 'cancelar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/contratos', [ContratoController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/contratos/{id}', [ContratoController::class, 'show'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/contratos/{id}/pdf', [ContratoController::class, 'pdf'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/contratos/gerar', [ContratoController::class, 'gerar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/contratos/{id}/assinar', [ContratoController::class, 'assinar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/site-admin', [SiteAdminController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/site-admin/identidade', [SiteAdminController::class, 'identidade'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/site-admin/identidade/salvar', [SiteAdminController::class, 'salvarIdentidade'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->get('/configuracoes', function () {
    header('Location: ' . base_url('/gerenciar/configuracoes'));
    exit;
}, [AuthMiddleware::class, LicenseMiddleware::class]);

$router->get('/usuarios', [UsuarioController::class, 'index'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/usuarios/novo', [UsuarioController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->get('/usuarios/{id}/editar', [UsuarioController::class, 'form'], [AuthMiddleware::class, LicenseMiddleware::class]);
$router->post('/usuarios/salvar', [UsuarioController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/usuarios/{id}/alternar', [UsuarioController::class, 'alternar'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);
$router->post('/usuarios/{id}/excluir', [UsuarioController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, CsrfMiddleware::class]);

$router->get('/gerenciar/{recurso}', [GenericController::class, 'listar'], [AuthMiddleware::class, LicenseMiddleware::class, GenericPermissionMiddleware::class]);
$router->get('/gerenciar/{recurso}/novo', [GenericController::class, 'formulario'], [AuthMiddleware::class, LicenseMiddleware::class, GenericPermissionMiddleware::class]);
$router->get('/gerenciar/{recurso}/{id}/editar', [GenericController::class, 'formulario'], [AuthMiddleware::class, LicenseMiddleware::class, GenericPermissionMiddleware::class]);
$router->post('/gerenciar/{recurso}/salvar', [GenericController::class, 'salvar'], [AuthMiddleware::class, LicenseMiddleware::class, GenericPermissionMiddleware::class, CsrfMiddleware::class]);
$router->post('/gerenciar/{recurso}/{id}/excluir', [GenericController::class, 'excluir'], [AuthMiddleware::class, LicenseMiddleware::class, GenericPermissionMiddleware::class, CsrfMiddleware::class]);
