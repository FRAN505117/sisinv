<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\UsuarioDAO;
use App\Helpers\Cookie;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;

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