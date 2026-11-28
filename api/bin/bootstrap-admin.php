<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Config;
use App\Core\Db;
use App\Models\Usuario;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

if ($argc !== 4) {
    fwrite(STDERR, "Uso: php bin/bootstrap-admin.php <nombre> <usuario> <correo>; contraseña por STDIN\n");
    exit(2);
}

Config::cargar(dirname(__DIR__) . '/.env');
$nombre = $argv[1];
$usuario = $argv[2];
$correo = $argv[3];
$contrasena = fgets(STDIN);
$contrasena = $contrasena === false ? '' : rtrim($contrasena, "\r\n");

$modelo = new Usuario([
    'nombre' => $nombre,
    'usuario' => $usuario,
    'correo' => $correo,
    'idrol' => 1,
]);

if (($error = $modelo->validar()) !== null) {
    fwrite(STDERR, $error . "\n");
    exit(2);
}
if (($error = Usuario::validarContrasena($contrasena)) !== null) {
    fwrite(STDERR, $error . "\n");
    exit(2);
}

$pdo = Db::conectar();
$bloqueo = (int) $pdo->query("SELECT GET_LOCK('sisinv.bootstrap_admin', 10)")->fetchColumn();
if ($bloqueo !== 1) {
    throw new RuntimeException('No se pudo obtener el bloqueo de inicialización.');
}

try {
    $pdo->beginTransaction();
    if ((int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() !== 0) {
        throw new RuntimeException('El bootstrap solo se permite cuando no existen usuarios.');
    }

    $rol = $pdo->prepare("SELECT idrol FROM roles WHERE nombre = 'Administrador' LIMIT 1");
    $rol->execute();
    $idRol = $rol->fetchColumn();
    if ($idRol === false) {
        throw new RuntimeException('No existe el rol Administrador; importa primero el esquema.');
    }

    $insertar = $pdo->prepare(
        'INSERT INTO usuarios (nombre, usuario, correo, contrasena, idrol, activo)
         VALUES (:nombre, :usuario, :correo, :contrasena, :idrol, 1)'
    );
    $insertar->execute([
        ':nombre' => $modelo->nombre,
        ':usuario' => $modelo->usuario,
        ':correo' => $modelo->correo,
        ':contrasena' => password_hash($contrasena, PASSWORD_DEFAULT),
        ':idrol' => (int) $idRol,
    ]);

    $idUsuario = $pdo->lastInsertId();
    $pdo->commit();
    fwrite(STDOUT, "Administrador inicial creado (ID {$idUsuario}).\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
} finally {
    $pdo->query("SELECT RELEASE_LOCK('sisinv.bootstrap_admin')");
}
