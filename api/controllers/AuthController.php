<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Dao\UsuarioDAO;
use App\Helpers\Cookie;
use App\Helpers\Correo;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use App\Models\Usuario;
use Throwable;

class AuthController
{
    public function login(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $credencial = trim((string) ($entrada['usuario'] ?? ''));
        $contrasena = (string) ($entrada['contrasena'] ?? '');
        $recordar = !empty($entrada['recordar']);

        if ($credencial === '' || $contrasena === '') {
            Respuesta::error('Ingresa tu usuario y contraseña', 422);
        }

        $dao = new UsuarioDAO();
        $usuario = $dao->buscarPorCredencial($credencial);

        if (!$usuario || (int) $usuario['activo'] !== 1 || !password_verify($contrasena, $usuario['contrasena'])) {
            Respuesta::error('Usuario o contraseña incorrectos', 401);
        }

        Sesion::regenerar();
        Sesion::establecerUsuario((int) $usuario['idusuario']);

        if ($recordar) {
            Cookie::establecer('recordarusuario', $usuario['usuario'], 30 * 86400, false);
        } else {
            Cookie::eliminar('recordarusuario');
        }

        $perfil = $dao->buscarPorIdConPermisos((int) $usuario['idusuario']);

        Respuesta::ok([
            'usuario' => $perfil,
            'preferencias' => $this->leerPreferencias(),
        ]);
    }

    public function logout(): void
    {
        Sesion::destruir();
        Respuesta::ok(['mensaje' => 'Sesión cerrada']);
    }

    public function me(): void
    {
        $perfil = Sesion::usuarioActual();
        if (!$perfil) {
            Respuesta::error('Sesión no iniciada', 401);
        }

        Respuesta::ok([
            'usuario' => $perfil,
            'preferencias' => $this->leerPreferencias(),
        ]);
    }

    public function olvide(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $correo = trim((string) ($entrada['correo'] ?? ''));

        if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            Respuesta::error('Ingresa un correo electrónico válido', 422);
        }

        $mensajeGenerico = 'Si el correo está registrado y activo, recibirás un enlace para restablecer tu contraseña.';

        $dao = new UsuarioDAO();
        $usuario = $dao->buscarPorCorreoActivo($correo);

        if ($usuario) {
            $tokenPlano = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $tokenPlano);
            $dao->crearTokenReset((int) $usuario['idusuario'], $tokenHash);

            $appUrl = rtrim((string) Config::get('APP_URL', 'http://localhost:5173'), '/');
            $enlace = "{$appUrl}/#/restablecer?token={$tokenPlano}";

            if (Config::get('APP_ENV', 'desarrollo') === 'desarrollo') {
                error_log("[SisInv Recuperacion] Enlace para {$usuario['correo']}: {$enlace}");
            }

            try {
                Correo::enviarRecuperacion($usuario['correo'], $usuario['nombre'], $enlace);
            } catch (Throwable $e) {
                error_log('[SisInv SMTP Error] ' . $e->getMessage());
            }
        }

        Respuesta::ok(['mensaje' => $mensajeGenerico]);
    }

    public function restablecer(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $token = trim((string) ($entrada['token'] ?? ''));
        $nueva = (string) ($entrada['contrasena'] ?? '');

        if ($token === '') {
            Respuesta::error('El token de recuperación es obligatorio', 422);
        }

        $errorClave = Usuario::validarContrasena($nueva);
        if ($errorClave !== null) {
            Respuesta::error($errorClave, 422);
        }

        $tokenHash = hash('sha256', $token);
        $hashContrasena = password_hash($nueva, PASSWORD_DEFAULT);

        $dao = new UsuarioDAO();
        $actualizado = $dao->consumirTokenReset($tokenHash, $hashContrasena);

        if (!$actualizado) {
            Respuesta::error('El enlace de recuperación no es válido o ya expiró', 400);
        }

        Respuesta::ok(['mensaje' => 'Contraseña restablecida correctamente. Ya puedes iniciar sesión.']);
    }

    public function cambiar(): void
    {
        $perfil = Sesion::usuarioActual();
        if (!$perfil) {
            Respuesta::error('Sesión no iniciada', 401);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $actual = (string) ($entrada['actual'] ?? '');
        $nueva = (string) ($entrada['nueva'] ?? '');

        if ($actual === '') {
            Respuesta::error('Ingresa tu contraseña actual', 422);
        }

        $errorClave = Usuario::validarContrasena($nueva);
        if ($errorClave !== null) {
            Respuesta::error($errorClave, 422);
        }

        $dao = new UsuarioDAO();
        $registro = $dao->buscarPorId((int) $perfil['idusuario']);

        if (!$registro || !password_verify($actual, $registro['contrasena'])) {
            Respuesta::error('La contraseña actual es incorrecta', 422);
        }

        $hashNuevo = password_hash($nueva, PASSWORD_DEFAULT);
        $dao->actualizarContrasena((int) $perfil['idusuario'], $hashNuevo);

        Respuesta::ok(['mensaje' => 'Contraseña actualizada correctamente']);
    }

    private function leerPreferencias(): array
    {
        return [
            'recordarusuario' => (string) Cookie::leer('recordarusuario', ''),
            'tema' => (string) Cookie::leer('tema', 'claro'),
            'filaspagina' => (int) Cookie::leer('filaspagina', 10),
            'ultimoalmacen' => (string) Cookie::leer('ultimoalmacen', ''),
        ];
    }
}