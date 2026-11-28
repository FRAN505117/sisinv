<?php

declare(strict_types=1);

namespace App\Core;

class Config
{
    private static array $vars = [];

    public static function cargar(string $rutaEnv): void
    {
        if (!is_file($rutaEnv)) {
            return;
        }

        $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            $pos = strpos($linea, '=');
            if ($pos === false) {
                continue;
            }

            $clave = trim(substr($linea, 0, $pos));
            $valor = trim(substr($linea, $pos + 1));

            $valorEntorno = getenv($clave);
            if ($valorEntorno !== false) {
                self::$vars[$clave] = $valorEntorno;
                $_ENV[$clave] = $valorEntorno;
                continue;
            }

            if (
                (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
                (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
            ) {
                $valor = substr($valor, 1, -1);
            }

            self::$vars[$clave] = $valor;
            $_ENV[$clave] = $valor;
        }
    }

    public static function get(string $clave, mixed $porDefecto = null): mixed
    {
        return self::$vars[$clave] ?? $_ENV[$clave] ?? $porDefecto;
    }
}