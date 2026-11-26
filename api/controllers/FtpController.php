<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\FtpCliente;
use App\Helpers\Respuesta;
use DomainException;
use RuntimeException;

class FtpController
{
    public function estado(): void
    {
        try {
            $ftp = new FtpCliente();
            Respuesta::ok($ftp->probarConexion());
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }

    public function listar(): void
    {
        $ruta = trim((string) ($_GET['ruta'] ?? ''));
        $crear = (string) ($_GET['crear'] ?? '') === '1';

        try {
            $ftp = new FtpCliente();
            Respuesta::ok($ftp->listar($ruta, $crear));
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 400);
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }

    public function crearCarpeta(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $ruta = trim((string) ($entrada['ruta'] ?? ''));
        $nombre = trim((string) ($entrada['nombre'] ?? ''));

        try {
            $ftp = new FtpCliente();
            $rutaCreada = $ftp->crearCarpeta($ruta, $nombre);
            Respuesta::ok([
                'ruta' => $rutaCreada,
                'mensaje' => 'Carpeta creada correctamente',
            ], 201);
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 422);
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }

    public function subir(): void
    {
        $ruta = trim((string) ($_POST['ruta'] ?? ''));

        if (!isset($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
            Respuesta::error('Debes seleccionar un archivo para subir', 422);
        }

        $archivo = $_FILES['archivo'];
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Respuesta::error('Error al recibir el archivo en PHP (código ' . ($archivo['error'] ?? -1) . ')', 422);
        }

        try {
            $ftp = new FtpCliente();
            $resultado = $ftp->subirArchivo(
                $ruta,
                (string) $archivo['tmp_name'],
                (string) $archivo['name']
            );
            Respuesta::ok([
                'archivo' => $resultado,
                'mensaje' => "Archivo '{$resultado['nombre']}' subido al servidor FTP",
            ], 201);
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 422);
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }

    public function descargar(): void
    {
        $ruta = trim((string) ($_GET['ruta'] ?? ''));

        try {
            $ftp = new FtpCliente();
            $archivo = $ftp->obtenerContenidoArchivo($ruta);

            header('Content-Type: ' . $archivo['mime']);
            header('Content-Disposition: attachment; filename="' . rawurlencode($archivo['nombre']) . '"; filename*=UTF-8\'\'' . rawurlencode($archivo['nombre']));
            header('Content-Length: ' . strlen($archivo['contenido']));
            header('Cache-Control: no-store');

            echo $archivo['contenido'];
            exit;
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 404);
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }

    public function renombrar(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $ruta = trim((string) ($entrada['ruta'] ?? ''));
        $nuevoNombre = trim((string) ($entrada['nuevonombre'] ?? ''));

        try {
            $ftp = new FtpCliente();
            $nuevaRuta = $ftp->renombrar($ruta, $nuevoNombre);
            Respuesta::ok([
                'ruta' => $nuevaRuta,
                'mensaje' => 'Elemento renombrado correctamente',
            ]);
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 422);
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }

    public function eliminar(): void
    {
        $ruta = trim((string) ($_GET['ruta'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? 'archivo'));

        try {
            $ftp = new FtpCliente();
            $ftp->eliminar($ruta, $tipo);
            Respuesta::ok(['mensaje' => 'Elemento eliminado del servidor FTP']);
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 409);
        } catch (RuntimeException $e) {
            Respuesta::error($e->getMessage(), 503);
        }
    }
}