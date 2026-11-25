<?php

declare(strict_types=1);

namespace App\Helpers;

class Respuesta
{
    public static function json(array $cuerpo, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function ok(mixed $datos = null, int $codigo = 200): never
    {
        self::json([
            'ok' => true,
            'datos' => $datos,
        ], $codigo);
    }

    public static function error(string $mensaje, int $codigo = 400): never
    {
        self::json([
            'ok' => false,
            'error' => $mensaje,
        ], $codigo);
    }
}