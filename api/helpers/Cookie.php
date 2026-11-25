<?php

declare(strict_types=1);

namespace App\Helpers;

class Cookie
{
    public static function establecer(string $nombre, string $valor, int $segundos = 2592000, bool $httpOnly = false): void
    {
        setcookie($nombre, $valor, [
            'expires' => time() + $segundos,
            'path' => '/',
            'secure' => Sesion::esHttps(),
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$nombre] = $valor;
    }

    public static function leer(string $nombre, mixed $porDefecto = null): mixed
    {
        return $_COOKIE[$nombre] ?? $porDefecto;
    }

    public static function caducar(string $nombre, bool $httpOnly = false): void
    {
        setcookie($nombre, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => Sesion::esHttps(),
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
    }

    public static function eliminar(string $nombre, bool $httpOnly = false): void
    {
        self::caducar($nombre, $httpOnly);
        unset($_COOKIE[$nombre]);
    }

    public static function eliminarTodas(array $nombres): void
    {
        foreach ($nombres as $nombre) {
            self::eliminar((string) $nombre);
        }
    }
}