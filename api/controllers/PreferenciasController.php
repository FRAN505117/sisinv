<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Respuesta;

class PreferenciasController
{
    private const DURACION_SEGUNDOS = 2592000; // 30 días

    private const DEFAULTS = [
        'tema' => 'claro',
        'filaspagina' => 10,
        'ultimoalmacen' => '',
        'compacto' => 0,
    ];

    public function obtener(): void
    {
        $prefs = $this->leerDesdeCookies();
        Respuesta::ok([
            'preferencias' => $prefs,
            'cookies' => $this->describirCookies($prefs),
        ]);
    }

    public function guardar(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];

        $tema = in_array(($entrada['tema'] ?? ''), ['claro', 'oscuro'], true)
            ? (string) $entrada['tema']
            : self::DEFAULTS['tema'];

        $filas = (int) ($entrada['filaspagina'] ?? self::DEFAULTS['filaspagina']);
        if (!in_array($filas, [5, 10, 20, 50], true)) {
            $filas = self::DEFAULTS['filaspagina'];
        }

        $almacenRaw = trim((string) ($entrada['ultimoalmacen'] ?? ''));
        $ultimoAlmacen = ($almacenRaw !== '' && ctype_digit($almacenRaw) && (int) $almacenRaw > 0)
            ? $almacenRaw
            : '';

        $compacto = !empty($entrada['compacto']) ? 1 : 0;

        $expira = time() + self::DURACION_SEGUNDOS;

        $this->escribirCookie('sisinv_tema', $tema, $expira);
        $this->escribirCookie('sisinv_filaspagina', (string) $filas, $expira);
        $this->escribirCookie('sisinv_ultimoalmacen', $ultimoAlmacen, $expira);
        $this->escribirCookie('sisinv_compacto', (string) $compacto, $expira);

        $prefs = [
            'tema' => $tema,
            'filaspagina' => $filas,
            'ultimoalmacen' => $ultimoAlmacen,
            'compacto' => $compacto,
        ];

        Respuesta::ok([
            'preferencias' => $prefs,
            'cookies' => $this->describirCookies($prefs),
            'mensaje' => 'Preferencias guardadas en cookies HTTP (vigencia: 30 días)',
        ]);
    }

    public function restablecer(): void
    {
        $expiraPasado = time() - 3600;

        foreach (['sisinv_tema', 'sisinv_filaspagina', 'sisinv_ultimoalmacen', 'sisinv_compacto'] as $nombre) {
            $this->escribirCookie($nombre, '', $expiraPasado);
            unset($_COOKIE[$nombre]);
        }

        Respuesta::ok([
            'preferencias' => self::DEFAULTS,
            'cookies' => $this->describirCookies(self::DEFAULTS),
            'mensaje' => 'Cookies de preferencias eliminadas y restablecidas a valores por defecto',
        ]);
    }

    private function leerDesdeCookies(): array
    {
        $tema = isset($_COOKIE['sisinv_tema']) && in_array($_COOKIE['sisinv_tema'], ['claro', 'oscuro'], true)
            ? (string) $_COOKIE['sisinv_tema']
            : self::DEFAULTS['tema'];

        $filasRaw = isset($_COOKIE['sisinv_filaspagina']) ? (int) $_COOKIE['sisinv_filaspagina'] : self::DEFAULTS['filaspagina'];
        $filas = in_array($filasRaw, [5, 10, 20, 50], true) ? $filasRaw : self::DEFAULTS['filaspagina'];

        $almRaw = isset($_COOKIE['sisinv_ultimoalmacen']) ? trim((string) $_COOKIE['sisinv_ultimoalmacen']) : '';
        $ultimoAlmacen = ($almRaw !== '' && ctype_digit($almRaw) && (int) $almRaw > 0) ? $almRaw : '';

        $compacto = isset($_COOKIE['sisinv_compacto']) && (string) $_COOKIE['sisinv_compacto'] === '1' ? 1 : 0;

        return [
            'tema' => $tema,
            'filaspagina' => $filas,
            'ultimoalmacen' => $ultimoAlmacen,
            'compacto' => $compacto,
        ];
    }

    private function escribirCookie(string $nombre, string $valor, int $expira): void
    {
        setcookie($nombre, $valor, [
            'expires' => $expira,
            'path' => '/',
            'secure' => false,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        if ($expira > time()) {
            $_COOKIE[$nombre] = $valor;
        }
    }

    private function describirCookies(array $prefs): array
    {
        return [
            [
                'nombre' => 'sisinv_tema',
                'valor' => $prefs['tema'],
                'activa' => isset($_COOKIE['sisinv_tema']),
                'expiracion' => '30 días (SameSite=Lax, Path=/)',
                'proposito' => 'Esquema de color claro u oscuro de la interfaz',
            ],
            [
                'nombre' => 'sisinv_filaspagina',
                'valor' => (string) $prefs['filaspagina'],
                'activa' => isset($_COOKIE['sisinv_filaspagina']),
                'expiracion' => '30 días (SameSite=Lax, Path=/)',
                'proposito' => 'Cantidad de registros paginados en Productos y Movimientos',
            ],
            [
                'nombre' => 'sisinv_ultimoalmacen',
                'valor' => $prefs['ultimoalmacen'] !== '' ? $prefs['ultimoalmacen'] : '(Todos)',
                'activa' => isset($_COOKIE['sisinv_ultimoalmacen']) && $_COOKIE['sisinv_ultimoalmacen'] !== '',
                'expiracion' => '30 días (SameSite=Lax, Path=/)',
                'proposito' => 'Almacén predeterminado mostrado en la barra superior y movimientos',
            ],
            [
                'nombre' => 'sisinv_compacto',
                'valor' => $prefs['compacto'] === 1 ? '1 (Compacto)' : '0 (Normal)',
                'activa' => isset($_COOKIE['sisinv_compacto']),
                'expiracion' => '30 días (SameSite=Lax, Path=/)',
                'proposito' => 'Densidad visual de las tablas del sistema',
            ],
        ];
    }
}