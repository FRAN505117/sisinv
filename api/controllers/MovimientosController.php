<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\MovimientoDAO;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use DomainException;

class MovimientosController
{
    public function listar(): void
    {
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        $desde = trim((string) ($_GET['desde'] ?? ''));
        $hasta = trim((string) ($_GET['hasta'] ?? ''));
        $idAlmacen = isset($_GET['idalmacen']) && $_GET['idalmacen'] !== ''
            ? (int) $_GET['idalmacen']
            : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = min(100, max(1, (int) ($_GET['limite'] ?? 10)));

        $dao = new MovimientoDAO();
        $resultado = $dao->listarMovimientos($tipo, $desde, $hasta, $idAlmacen, $page, $limite);
        Respuesta::ok($resultado);
    }

    public function detalle(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de movimiento inválido', 400);
        }

        $dao = new MovimientoDAO();
        $movimiento = $dao->obtenerMovimientoPorId($id);
        if (!$movimiento) {
            Respuesta::error('Movimiento no encontrado', 404);
        }

        Respuesta::ok($movimiento);
    }

    public function crear(): void
    {
        $usuarioActual = Sesion::usuarioActual();
        if (!$usuarioActual) {
            Respuesta::error('Sesión no iniciada', 401);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $tipo = trim((string) ($entrada['tipo'] ?? ''));

        if (!in_array($tipo, ['entrada', 'salida', 'transferencia'], true)) {
            Respuesta::error('El tipo de movimiento debe ser entrada, salida o transferencia', 422);
        }

        $origenRaw = $entrada['idalmacenorigen'] ?? null;
        $destinoRaw = $entrada['idalmacendestino'] ?? null;
        $provRaw = $entrada['idproveedor'] ?? null;

        $idAlmacenOrigen = ($origenRaw !== null && $origenRaw !== '' && (int) $origenRaw > 0)
            ? (int) $origenRaw
            : null;
        $idAlmacenDestino = ($destinoRaw !== null && $destinoRaw !== '' && (int) $destinoRaw > 0)
            ? (int) $destinoRaw
            : null;
        $idProveedor = ($provRaw !== null && $provRaw !== '' && (int) $provRaw > 0)
            ? (int) $provRaw
            : null;

        if ($tipo === 'entrada') {
            if ($idAlmacenDestino === null) {
                Respuesta::error('Debes seleccionar un almacén de destino para la entrada', 422);
            }
            $idAlmacenOrigen = null;
        } elseif ($tipo === 'salida') {
            if ($idAlmacenOrigen === null) {
                Respuesta::error('Debes seleccionar un almacén de origen para la salida', 422);
            }
            $idAlmacenDestino = null;
            $idProveedor = null;
        } else {
            if ($idAlmacenOrigen === null || $idAlmacenDestino === null) {
                Respuesta::error('Debes seleccionar almacén de origen y almacén de destino', 422);
            }
            if ($idAlmacenOrigen === $idAlmacenDestino) {
                Respuesta::error('El almacén de origen y destino deben ser distintos', 422);
            }
            $idProveedor = null;
        }

        $motivo = trim((string) ($entrada['motivo'] ?? ''));
        $motivoLimpio = $motivo !== '' ? mb_substr($motivo, 0, 255) : null;

        $detalles = $entrada['detalles'] ?? [];
        if (!is_array($detalles) || count($detalles) === 0) {
            Respuesta::error('Debes agregar al menos un producto al movimiento', 422);
        }

        $lineasValidas = [];
        foreach ($detalles as $idx => $item) {
            $numLinea = $idx + 1;
            $idProd = (int) ($item['idproducto'] ?? 0);
            $cant = round((float) ($item['cantidad'] ?? 0), 3);

            if ($idProd <= 0) {
                Respuesta::error("Selecciona un producto válido en la línea {$numLinea}", 422);
            }
            if ($cant <= 0) {
                Respuesta::error("La cantidad debe ser mayor a cero en la línea {$numLinea}", 422);
            }

            $lineasValidas[] = [
                'idproducto' => $idProd,
                'cantidad' => $cant,
            ];
        }

        $dao = new MovimientoDAO();
        try {
            $idMovimiento = $dao->registrarMovimiento(
                $tipo,
                $idAlmacenOrigen,
                $idAlmacenDestino,
                $idProveedor,
                (int) $usuarioActual['idusuario'],
                $motivoLimpio,
                $lineasValidas
            );

            Respuesta::ok([
                'idmovimiento' => $idMovimiento,
                'mensaje' => 'Movimiento registrado correctamente',
            ], 201);
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 409);
        }
    }
}