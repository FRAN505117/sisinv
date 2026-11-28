<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Entrada;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use App\Dao\CatalogoDAO;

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
        $entrada = Entrada::json();

        $tema = array_key_exists('tema', $entrada) ? $entrada['tema'] : self::DEFAULTS['tema'];
        if (!is_string($tema) || !in_array($tema, ['claro', 'oscuro'], true)) {
            Respuesta::error('El tema debe ser claro u oscuro', 422);
        }

        $filasRaw = array_key_exists('filaspagina', $entrada)
            ? $entrada['filaspagina']
            : self::DEFAULTS['filaspagina'];
        if (!in_array($filasRaw, [5, 10, 20, 50, '5', '10', '20', '50'], true)) {
            Respuesta::error('Las filas por página deben ser 5, 10, 20 o 50', 422);
        }
        $filas = (int) $filasRaw;

        $almacenRaw = array_key_exists('ultimoalmacen', $entrada) ? $entrada['ultimoalmacen'] : '';
        if (!is_string($almacenRaw) && !is_int($almacenRaw)) {
            Respuesta::error('El almacén predeterminado debe ser un identificador entero positivo', 422);
        }
        $almacenTexto = trim((string) $almacenRaw);
        $ultimoAlmacen = '';
        if ($almacenTexto !== '') {
            $idAlmacen = Entrada::enteroPositivo($almacenTexto);
            if ($idAlmacen === null) {
                Respuesta::error('El almacén predeterminado debe ser un identificador entero positivo', 422);
            }
            $almacen = (new CatalogoDAO())->buscarAlmacenPorId($idAlmacen);
            if (!$almacen || (int) $almacen['activo'] !== 1) {
                Respuesta::error('El almacén predeterminado no existe o está inactivo', 422);
            }
            $ultimoAlmacen = (string) $idAlmacen;
        }

        $compactoRaw = array_key_exists('compacto', $entrada) ? $entrada['compacto'] : 0;
        if (!in_array($compactoRaw, [true, false, 0, 1, '0', '1'], true)) {
            Respuesta::error('La opción compacto debe ser booleana', 422);
        }
        $compacto = in_array($compactoRaw, [true, 1, '1'], true) ? 1 : 0;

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
            'secure' => Sesion::esHttps(),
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