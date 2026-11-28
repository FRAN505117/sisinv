<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\MovimientoDAO;
use App\Helpers\Entrada;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use DomainException;

class MovimientosController
{
    public function listar(): void
    {
        $tipo = Entrada::texto($_GET['tipo'] ?? '', 15);
        $desde = Entrada::texto($_GET['desde'] ?? '', 10);
        $hasta = Entrada::texto($_GET['hasta'] ?? '', 10);
        if ($tipo === null || $desde === null || $hasta === null) {
            Respuesta::error('Los filtros de movimiento deben ser texto válido dentro del límite permitido', 422);
        }
        $idAlmacen = $this->idOpcional($_GET['idalmacen'] ?? null, 'almacén');
        $page = $this->enteroQuery('page', 1, PHP_INT_MAX);
        $limite = $this->enteroQuery('limite', 10, 100);

        $dao = new MovimientoDAO();
        $resultado = $dao->listarMovimientos($tipo, $desde, $hasta, $idAlmacen, $page, $limite);
        Respuesta::ok($resultado);
    }

    public function detalle(array $params): void
    {
        $id = Entrada::enteroPositivo($params['id'] ?? null);
        if ($id === null) {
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

        $entrada = Entrada::json();
        $tipo = $entrada['tipo'] ?? null;

        if (!is_string($tipo) || !in_array($tipo, ['entrada', 'salida', 'transferencia'], true)) {
            Respuesta::error('El tipo de movimiento debe ser entrada, salida o transferencia', 422);
        }

        $origenRaw = $entrada['idalmacenorigen'] ?? null;
        $destinoRaw = $entrada['idalmacendestino'] ?? null;
        $provRaw = $entrada['idproveedor'] ?? null;

        $idAlmacenOrigen = $this->idOpcional($origenRaw, 'almacén de origen');
        $idAlmacenDestino = $this->idOpcional($destinoRaw, 'almacén de destino');
        $idProveedor = $this->idOpcional($provRaw, 'proveedor');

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

        $motivoRaw = $entrada['motivo'] ?? null;
        if ($motivoRaw !== null && !is_string($motivoRaw)) {
            Respuesta::error('El motivo debe ser texto', 422);
        }
        $motivo = Entrada::texto($motivoRaw ?? '', 255);
        if ($motivo === null) {
            Respuesta::error('El motivo debe ser texto UTF-8 de hasta 255 caracteres', 422);
        }
        if (preg_match('/^(Merma|Ajuste)\b/iu', $motivo)
            && (!preg_match('/^(?:Merma|Ajuste)\b\s*:?\s*(.*)$/iu', $motivo, $coincidencia)
                || mb_strlen(trim($coincidencia[1]), 'UTF-8') < 3)) {
            Respuesta::error('El motivo de Merma o Ajuste debe incluir al menos 3 caracteres después de la categoría', 422);
        }
        $motivoLimpio = $motivo !== '' ? $motivo : null;

        $detalles = $entrada['detalles'] ?? [];
        if (!is_array($detalles) || !array_is_list($detalles) || count($detalles) === 0 || count($detalles) > 100) {
            Respuesta::error('Los detalles deben ser una lista de 1 a 100 productos', 422);
        }

        $lineasValidas = [];
        $totalesPorProducto = [];
        foreach ($detalles as $idx => $item) {
            $numLinea = $idx + 1;
            if (!is_array($item) || array_is_list($item)) {
                Respuesta::error("La línea {$numLinea} debe ser un objeto de producto", 422);
            }
            $idProd = Entrada::enteroPositivo($item['idproducto'] ?? null);
            $cant = Entrada::decimal($item['cantidad'] ?? null, 3);

            if ($idProd === null) {
                Respuesta::error("Selecciona un producto válido en la línea {$numLinea}", 422);
            }
            if ($cant === null || $cant === '0.000') {
                Respuesta::error("La cantidad debe ser un decimal positivo con hasta 3 decimales en la línea {$numLinea}", 422);
            }
            [$enteroCant, $fraccionCant] = explode('.', $cant);
            $unidadesMili = ((int) $enteroCant * 1000) + (int) $fraccionCant;
            $totalesPorProducto[$idProd] = ($totalesPorProducto[$idProd] ?? 0) + $unidadesMili;
            if ($totalesPorProducto[$idProd] > 999999999999) {
                Respuesta::error("La cantidad consolidada excede el máximo permitido en la línea {$numLinea}", 422);
            }

            $lineasValidas[] = [
                'idproducto' => $idProd,
                'cantidad' => $cant,
            ];
        }

        $dao = new MovimientoDAO();
        $unidades = $dao->obtenerUnidadesProductos(array_column($lineasValidas, 'idproducto'));
        foreach ($lineasValidas as $idx => $linea) {
            $unidad = mb_strtolower(trim($unidades[$linea['idproducto']] ?? ''), 'UTF-8');
            $unidadPermiteDecimal = in_array($unidad, ['kg', 'litro', 'metro', 'gramo'], true);
            if (!$unidadPermiteDecimal) {
                [, $fraccion] = explode('.', $linea['cantidad']);
                if ($fraccion !== '000') {
                    Respuesta::error(
                        'La cantidad debe ser entera para la unidad del producto en la línea ' . ($idx + 1),
                        422
                    );
                }
            }
        }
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

    private function idOpcional(mixed $valor, string $campo): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $id = Entrada::enteroPositivo($valor);
        if ($id === null) {
            Respuesta::error("El {$campo} debe ser un identificador entero positivo", 422);
        }
        return $id;
    }

    private function enteroQuery(string $campo, int $porDefecto, int $maximo): int
    {
        if (!isset($_GET[$campo]) || $_GET[$campo] === '') {
            return $porDefecto;
        }
        $valor = Entrada::enteroPositivo($_GET[$campo]);
        if ($valor === null || $valor > $maximo) {
            Respuesta::error("El parámetro {$campo} debe ser un entero positivo dentro del rango permitido", 422);
        }
        return $valor;
    }
}