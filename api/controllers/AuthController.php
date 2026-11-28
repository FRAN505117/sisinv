<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Dao\UsuarioDAO;
use App\Helpers\Cookie;
use App\Helpers\Correo;
use App\Helpers\Entrada;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use App\Models\Usuario;
use Throwable;

class AuthController
{
    public function login(): void
    {
        $entrada = Entrada::json();
        $credencialRaw = $entrada['usuario'] ?? null;
        $contrasena = $entrada['contrasena'] ?? null;
        $recordarRaw = array_key_exists('recordar', $entrada) ? $entrada['recordar'] : false;
        if (!is_string($credencialRaw) || !is_string($contrasena)) {
            Respuesta::error('El usuario y la contraseña deben ser texto válido', 422);
        }
        $this->validarLongitudAuth($credencialRaw, 150, 'El usuario');
        $this->validarLongitudAuth($contrasena, 128, 'La contraseña');
        $credencial = Entrada::texto($credencialRaw, 150);
        if ($credencial === null) {
            Respuesta::error('El usuario debe ser texto UTF-8 de hasta 150 caracteres', 422);
        }
        if (!in_array($recordarRaw, [true, false, 0, 1, '0', '1'], true)) {
            Respuesta::error('El campo recordar debe ser booleano', 422);
        }
        $credencial = trim($credencial);
        $recordar = in_array($recordarRaw, [true, 1, '1'], true);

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
        $entrada = Entrada::json();
        $correo = Entrada::texto($entrada['correo'] ?? null, 150);

        if ($correo === null || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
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
        $entrada = Entrada::json();
        $token = $entrada['token'] ?? null;
        $nueva = $entrada['contrasena'] ?? null;

        if (!is_string($token) || !is_string($nueva)) {
            Respuesta::error('El token de recuperación es obligatorio', 422);
        }
        if (!preg_match('/^[a-fA-F0-9]{64}$/D', $token)) {
            Respuesta::error('El token de recuperación debe tener exactamente 64 caracteres hexadecimales', 422);
        }
        $this->validarLongitudAuth($nueva, 128, 'La contraseña');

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

        $entrada = Entrada::json();
        $actual = $entrada['actual'] ?? null;
        $nueva = $entrada['nueva'] ?? null;

        if (!is_string($actual) || !is_string($nueva) || $actual === '') {
            Respuesta::error('Ingresa tu contraseña actual', 422);
        }
        $this->validarLongitudAuth($actual, 128, 'La contraseña actual');
        $this->validarLongitudAuth($nueva, 128, 'La contraseña nueva');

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

    private function validarLongitudAuth(string $valor, int $maximo, string $campo): void
    {
        if (mb_strlen($valor, 'UTF-8') > $maximo) {
            Respuesta::error("{$campo} no debe exceder {$maximo} caracteres", 422);
        }
    }
}