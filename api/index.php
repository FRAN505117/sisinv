<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\CatalogosController;
use App\Controllers\FtpController;
use App\Controllers\MovimientosController;
use App\Controllers\PreferenciasController;
use App\Controllers\ReportesController;
use App\Controllers\UsuariosController;
use App\Core\Config;
use App\Core\Router;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;

Config::cargar(__DIR__ . '/.env');

header('X-Content-Type-Options: nosniff');

$esDesarrollo = Config::get('APP_ENV') === 'desarrollo';
ini_set('display_errors', '0');

set_exception_handler(function (Throwable $e) use ($esDesarrollo): void {
    error_log('[SisInv Error] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    $mensaje = $esDesarrollo ? $e->getMessage() : 'Error interno del servidor';
    Respuesta::error($mensaje, 500);
});

if (Config::get('APP_ENV') === 'produccion') {
    $requeridas = ['APP_URL', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'MAIL_HOST', 'MAIL_USER', 'MAIL_PASS'];
    foreach ($requeridas as $clave) {
        if (trim((string) Config::get($clave, '')) === '') {
            error_log('[SisInv Config] Falta una variable requerida para producción: ' . $clave);
            Respuesta::error('Configuración de producción incompleta', 500);
        }
    }

    if (!str_starts_with(strtolower((string) Config::get('APP_URL')), 'https://')) {
        error_log('[SisInv Config] APP_URL de producción debe usar HTTPS.');
        Respuesta::error('Configuración de producción incompleta', 500);
    }
}

Sesion::iniciar();

$router = new Router();

// Autenticación y contraseñas
$router->post('/auth/login', [AuthController::class, 'login'], null, true);
$router->post('/auth/logout', [AuthController::class, 'logout'], null, true);
$router->post('/auth/olvide', [AuthController::class, 'olvide'], null, true);
$router->post('/auth/restablecer', [AuthController::class, 'restablecer'], null, true);
$router->post('/auth/cambiar', [AuthController::class, 'cambiar']);
$router->get('/me', [AuthController::class, 'me']);

// Dashboard ejecutivo
$router->get('/dashboard', [ReportesController::class, 'dashboard'], 'reportes.ver');

// Preferencias y gestión integral de cookies
$router->get('/preferencias', [PreferenciasController::class, 'obtener']);
$router->post('/preferencias', [PreferenciasController::class, 'guardar']);
$router->delete('/preferencias', [PreferenciasController::class, 'restablecer']);

// Usuarios, roles y permisos
$router->get('/usuarios', [UsuariosController::class, 'listarUsuarios'], 'usuarios.admin');
$router->post('/usuarios', [UsuariosController::class, 'crearUsuario'], 'usuarios.admin');
$router->put('/usuarios/{id}', [UsuariosController::class, 'actualizarUsuario'], 'usuarios.admin');
$router->delete('/usuarios/{id}', [UsuariosController::class, 'eliminarUsuario'], 'usuarios.admin');

$router->get('/roles', [UsuariosController::class, 'listarRoles'], 'usuarios.admin');
$router->post('/roles', [UsuariosController::class, 'crearRol'], 'usuarios.admin');
$router->put('/roles/{id}', [UsuariosController::class, 'actualizarRol'], 'usuarios.admin');
$router->delete('/roles/{id}', [UsuariosController::class, 'eliminarRol'], 'usuarios.admin');

$router->get('/permisos', [UsuariosController::class, 'listarPermisos'], 'usuarios.admin');
$router->put('/roles/{id}/permisos', [UsuariosController::class, 'guardarPermisosRol'], 'usuarios.admin');

// Catálogos: categorías, almacenes y proveedores
$router->get('/categorias', [CatalogosController::class, 'listarCategorias'], 'catalogos.ver');
$router->post('/categorias', [CatalogosController::class, 'crearCategoria'], 'catalogos.editar');
$router->put('/categorias/{id}', [CatalogosController::class, 'actualizarCategoria'], 'catalogos.editar');
$router->delete('/categorias/{id}', [CatalogosController::class, 'eliminarCategoria'], 'catalogos.editar');

$router->get('/almacenes', [CatalogosController::class, 'listarAlmacenes'], 'catalogos.ver');
$router->post('/almacenes', [CatalogosController::class, 'crearAlmacen'], 'catalogos.editar');
$router->put('/almacenes/{id}', [CatalogosController::class, 'actualizarAlmacen'], 'catalogos.editar');
$router->delete('/almacenes/{id}', [CatalogosController::class, 'eliminarAlmacen'], 'catalogos.editar');

$router->get('/proveedores', [CatalogosController::class, 'listarProveedores'], 'catalogos.ver');
$router->post('/proveedores', [CatalogosController::class, 'crearProveedor'], 'catalogos.editar');
$router->put('/proveedores/{id}', [CatalogosController::class, 'actualizarProveedor'], 'catalogos.editar');
$router->delete('/proveedores/{id}', [CatalogosController::class, 'eliminarProveedor'], 'catalogos.editar');

// Productos y existencias
$router->get('/productos', [CatalogosController::class, 'listarProductos'], 'productos.ver');
$router->post('/productos', [CatalogosController::class, 'crearProducto'], 'productos.editar');
$router->put('/productos/{id}', [CatalogosController::class, 'actualizarProducto'], 'productos.editar');
$router->delete('/productos/{id}', [CatalogosController::class, 'eliminarProducto'], 'productos.editar');
$router->get('/productos/{id}/existencias', [CatalogosController::class, 'existenciasProducto'], 'productos.ver');

// Movimientos transaccionales
$router->get('/movimientos', [MovimientosController::class, 'listar'], 'movimientos.ver');
$router->get('/movimientos/{id}', [MovimientosController::class, 'detalle'], 'movimientos.ver');
$router->post('/movimientos', [MovimientosController::class, 'crear'], 'movimientos.crear');

// Explorador y evidencias FTP (FileZilla Server)
$router->get('/ftp/estado', [FtpController::class, 'estado'], 'archivos.gestionar');
$router->get('/ftp/listar', [FtpController::class, 'listar'], 'archivos.gestionar');
$router->post('/ftp/carpeta', [FtpController::class, 'crearCarpeta'], 'archivos.gestionar');
$router->post('/ftp/subir', [FtpController::class, 'subir'], 'archivos.gestionar');
$router->get('/ftp/descargar', [FtpController::class, 'descargar'], 'archivos.gestionar');
$router->put('/ftp/renombrar', [FtpController::class, 'renombrar'], 'archivos.gestionar');
$router->delete('/ftp/eliminar', [FtpController::class, 'eliminar'], 'archivos.gestionar');

// Reportes y exportación PDF / Excel
$router->get('/reportes/datos', [ReportesController::class, 'datos'], 'reportes.ver');
$router->get('/reportes/exportar', [ReportesController::class, 'exportar'], 'reportes.exportar');

$router->despachar();