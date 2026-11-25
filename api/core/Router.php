<?php

declare(strict_types=1);

namespace App\Core;

use App\Dao\UsuarioDAO;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;

class Router
{
    private array $rutas = [];

    public function agregar(string $metodo, string $patron, array $accion, ?string $permiso = null, bool $publica = false): void
    {
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $patron);
        $this->rutas[] = [
            'metodo' => strtoupper($metodo),
            'regex' => '#^' . $regex . '$#',
            'accion' => $accion,
            'permiso' => $permiso,
            'publica' => $publica,
        ];
    }

    public function get(string $patron, array $accion, ?string $permiso = null, bool $publica = false): void
    {
        $this->agregar('GET', $patron, $accion, $permiso, $publica);
    }

    public function post(string $patron, array $accion, ?string $permiso = null, bool $publica = false): void
    {
        $this->agregar('POST', $patron, $accion, $permiso, $publica);
    }

    public function put(string $patron, array $accion, ?string $permiso = null, bool $publica = false): void
    {
        $this->agregar('PUT', $patron, $accion, $permiso, $publica);
    }

    public function delete(string $patron, array $accion, ?string $permiso = null, bool $publica = false): void
    {
        $this->agregar('DELETE', $patron, $accion, $permiso, $publica);
    }

    public function despachar(): void
    {
        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uriPath, $scriptDir)) {
            $ruta = substr($uriPath, strlen($scriptDir));
        } else {
            $ruta = $uriPath;
        }

        $ruta = '/' . ltrim($ruta, '/');
        if ($ruta !== '/') {
            $ruta = rtrim($ruta, '/');
        }

        foreach ($this->rutas as $item) {
            if ($item['metodo'] !== $metodo) {
                continue;
            }

            if (!preg_match($item['regex'], $ruta, $coincidencias)) {
                continue;
            }

            $params = array_filter($coincidencias, 'is_string', ARRAY_FILTER_USE_KEY);

            if (!$item['publica']) {
                $idUsuario = Sesion::idUsuario();
                if ($idUsuario === null) {
                    Respuesta::error('Sesión no iniciada o expirada', 401);
                }

                $dao = new UsuarioDAO();
                $usuarioActual = $dao->buscarPorIdConPermisos($idUsuario);

                if (!$usuarioActual || $usuarioActual['activo'] !== 1) {
                    Sesion::destruir();
                    Respuesta::error('Tu cuenta está inactiva o ya no existe', 401);
                }

                Sesion::setUsuarioActual($usuarioActual);

                if ($item['permiso'] !== null && !in_array($item['permiso'], $usuarioActual['permisos'], true)) {
                    Respuesta::error('No tienes permiso para realizar esta acción', 403);
                }
            }

            [$claseControlador, $metodoControlador] = $item['accion'];
            $controlador = new $claseControlador();
            $controlador->$metodoControlador($params);
            return;
        }

        Respuesta::error('Ruta no encontrada', 404);
    }
}