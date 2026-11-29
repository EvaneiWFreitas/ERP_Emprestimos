<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('BASE_URL', rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')))), '/'));

Env::load(ROOT_PATH . '.env');
require ROOT_PATH . 'app/Helpers/functions.php';
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

$debug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . 'storage/logs/error.log');

if (!is_dir(ROOT_PATH . 'storage/logs')) {
    mkdir(ROOT_PATH . 'storage/logs', 0775, true);
}

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL : '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('ERPSESSID');
    session_start();
}

$timeout = max(5, (int) config('sessao_minutos', '60')) * 60;
if (isset($_SESSION['_login_at']) && time() - (int) $_SESSION['_login_at'] > $timeout) {
    $_SESSION = [];
    flash('Sessão expirada. Faça login novamente.', 'warning');
}

set_exception_handler(function (Throwable $e) use ($debug): void {
    error_log('Exceção não tratada: ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        return;
    }
    echo '<!doctype html><html lang="pt-br"><meta charset="utf-8"><title>Erro interno</title>'
        . '<body style="font-family:system-ui;padding:40px"><h1>Erro interno</h1>'
        . '<p>Não foi possível processar a solicitação. O incidente foi registrado nos logs.</p>'
        . '<a href="' . htmlspecialchars(BASE_URL) . '">Voltar</a></body></html>';
});

if (!defined('ERP_NO_DISPATCH') || ERP_NO_DISPATCH !== true) {
    $request = Request::capture();
    $router = new Router();
    require ROOT_PATH . 'routes/web.php';
    $router->dispatch($request);
}
