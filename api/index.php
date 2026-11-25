<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\Controllers\AuthController;
use App\Core\Config;
use App\Core\Router;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;

Config::cargar(__DIR__ . '/.env');

header('X-Content-Type-Options: nosniff');

$esProduccion = Config::get('APP_ENV', 'desarrollo') === 'produccion';
ini_set('display_errors', $esProduccion ? '0' : '0');

set_exception_handler(function (Throwable $e) use ($esProduccion): void {
    error_log('[SisInv Error] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    $mensaje = $esProduccion ? 'Error interno del servidor' : $e->getMessage();
    Respuesta::error($mensaje, 500);
});

Sesion::iniciar();

$router = new Router();

// Autenticación
$router->post('/auth/login', [AuthController::class, 'login'], null, true);
$router->post('/auth/logout', [AuthController::class, 'logout'], null, true);
$router->get('/me', [AuthController::class, 'me']);

$router->despachar();