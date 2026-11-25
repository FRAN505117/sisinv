<?php

declare(strict_types=1);

namespace App\Helpers;

class Sesion
{
    private static ?array $usuarioActual = null;

    public static function esHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    }

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('sisinv_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => self::esHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function regenerar(): void
    {
        self::iniciar();
        session_regenerate_id(true);
    }

    public static function establecerUsuario(int $idUsuario): void
    {
        self::iniciar();
        $_SESSION['idusuario'] = $idUsuario;
    }

    public static function idUsuario(): ?int
    {
        self::iniciar();
        return isset($_SESSION['idusuario']) ? (int) $_SESSION['idusuario'] : null;
    }

    public static function setUsuarioActual(?array $usuario): void
    {
        self::$usuarioActual = $usuario;
    }

    public static function usuarioActual(): ?array
    {
        return self::$usuarioActual;
    }

    public static function destruir(): void
    {
        self::iniciar();
        $_SESSION = [];
        self::$usuarioActual = null;

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }
}