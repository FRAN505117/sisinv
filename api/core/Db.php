<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

class Db
{
    private static ?PDO $instancia = null;

    public static function conectar(): PDO
    {
        if (self::$instancia === null) {
            $host = (string) Config::get('DB_HOST', '127.0.0.1');
            $nombre = (string) Config::get('DB_NAME', 'sisinv');
            $usuario = (string) Config::get('DB_USER', 'root');
            $clave = (string) Config::get('DB_PASS', '');

            $dsn = "mysql:host={$host};dbname={$nombre};charset=utf8mb4";

            self::$instancia = new PDO($dsn, $usuario, $clave, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$instancia;
    }
}