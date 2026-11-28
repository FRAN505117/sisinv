<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\FtpCliente;
use App\Helpers\Entrada;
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
        $ruta = Entrada::texto($_GET['ruta'] ?? '', 1024);
        if ($ruta === null) {
            Respuesta::error('La ruta debe ser texto UTF-8 de hasta 1024 caracteres', 422);
        }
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
        $entrada = Entrada::json();
        $ruta = Entrada::texto($entrada['ruta'] ?? '', 1024);
        $nombre = Entrada::texto($entrada['nombre'] ?? null, 120);
        if ($ruta === null || $nombre === null) {
            Respuesta::error('La ruta o el nombre de carpeta no son válidos', 422);
        }
        if (!Entrada::nombreFtpValido($nombre)) {
            Respuesta::error('El nombre de carpeta debe tener de 1 a 120 caracteres válidos y no puede ser un nombre reservado de Windows', 422);
        }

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
        $ruta = Entrada::texto($_POST['ruta'] ?? '', 1024);
        if ($ruta === null) {
            Respuesta::error('La ruta debe ser texto UTF-8 de hasta 1024 caracteres', 422);
        }

        if (!isset($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
            Respuesta::error('Debes seleccionar un archivo para subir', 422);
        }

        $archivo = $_FILES['archivo'];
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Respuesta::error('Error al recibir el archivo en PHP (código ' . ($archivo['error'] ?? -1) . ')', 422);
        }
        if (!isset($archivo['name']) || !is_string($archivo['name'])
            || !Entrada::nombreFtpValido($archivo['name'])) {
            Respuesta::error('El nombre del archivo debe tener de 1 a 120 caracteres válidos y no puede ser un nombre reservado de Windows', 422);
        }
        if (!isset($archivo['tmp_name']) || !is_string($archivo['tmp_name'])) {
            Respuesta::error('No se recibió una ruta temporal válida para el archivo', 422);
        }

        try {
            FtpCliente::validarArchivo((string) $archivo['tmp_name'], $archivo['name']);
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
        $ruta = Entrada::texto($_GET['ruta'] ?? '', 1024);
        if ($ruta === null) {
            Respuesta::error('La ruta debe ser texto UTF-8 de hasta 1024 caracteres', 422);
        }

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
        $entrada = Entrada::json();
        $ruta = Entrada::texto($entrada['ruta'] ?? null, 1024);
        $nuevoNombre = Entrada::texto($entrada['nuevonombre'] ?? null, 120);
        if ($ruta === null || $nuevoNombre === null) {
            Respuesta::error('La ruta o el nuevo nombre no son válidos', 422);
        }
        if (!Entrada::nombreFtpValido($nuevoNombre)) {
            Respuesta::error('El nuevo nombre debe tener de 1 a 120 caracteres válidos y no puede ser un nombre reservado de Windows', 422);
        }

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
        $ruta = Entrada::texto($_GET['ruta'] ?? '', 1024);
        $tipo = $_GET['tipo'] ?? 'archivo';
        if ($ruta === null || !in_array($tipo, ['archivo', 'carpeta'], true)) {
            Respuesta::error('La ruta o el tipo de elemento no son válidos', 422);
        }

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