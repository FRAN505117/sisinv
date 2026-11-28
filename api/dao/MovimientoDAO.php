<?php

declare(strict_types=1);

namespace App\Dao;

use App\Core\Db;
use App\Helpers\Entrada;
use DomainException;
use PDO;
use Throwable;

class MovimientoDAO
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Db::conectar();
    }

    public function listarMovimientos(
        string $tipo = '',
        string $desde = '',
        string $hasta = '',
        ?int $idAlmacen = null,
        int $page = 1,
        int $limite = 10
    ): array {
        $condiciones = [];
        $params = [];

        if (in_array($tipo, ['entrada', 'salida', 'transferencia'], true)) {
            $condiciones[] = 'm.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }

        if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $condiciones[] = 'm.fecha >= :desde';
            $params[':desde'] = $desde . ' 00:00:00';
        }

        if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $condiciones[] = 'm.fecha <= :hasta';
            $params[':hasta'] = $hasta . ' 23:59:59';
        }

        if ($idAlmacen !== null && $idAlmacen > 0) {
            $condiciones[] = '(m.idalmacenorigen = :idalmacen1 OR m.idalmacendestino = :idalmacen2)';
            $params[':idalmacen1'] = $idAlmacen;
            $params[':idalmacen2'] = $idAlmacen;
        }

        $where = count($condiciones) > 0 ? 'WHERE ' . implode(' AND ', $condiciones) : '';

        $sqlTotal = "SELECT COUNT(*) FROM movimientos m {$where}";
        $stmtTotal = $this->pdo->prepare($sqlTotal);
        $stmtTotal->execute($params);
        $total = (int) $stmtTotal->fetchColumn();

        $offset = max(0, ($page - 1) * $limite);

        $sql = "SELECT m.idmovimiento, m.tipo, m.idalmacenorigen, m.idalmacendestino,
                       m.idproveedor, m.idusuario, m.motivo, m.fecha,
                       ao.nombre AS almacenorigen,
                       ad.nombre AS almacendestino,
                       pr.nombre AS proveedor,
                       u.nombre AS usuario,
                       u.usuario AS username,
                       COALESCE(dm.totallineas, 0) AS totallineas,
                       COALESCE(dm.totalunidades, 0) AS totalunidades,
                       COALESCE(dm.totalcosto, 0) AS totalcosto
                FROM movimientos m
                LEFT JOIN almacenes ao ON ao.idalmacen = m.idalmacenorigen
                LEFT JOIN almacenes ad ON ad.idalmacen = m.idalmacendestino
                LEFT JOIN proveedores pr ON pr.idproveedor = m.idproveedor
                INNER JOIN usuarios u ON u.idusuario = m.idusuario
                LEFT JOIN (
                  SELECT idmovimiento,
                         COUNT(*) AS totallineas,
                         COALESCE(SUM(cantidad), 0) AS totalunidades,
                         COALESCE(SUM(cantidad * costo), 0) AS totalcosto
                  FROM detallemovimientos
                  GROUP BY idmovimiento
                ) dm ON dm.idmovimiento = m.idmovimiento
                {$where}
                ORDER BY m.fecha DESC, m.idmovimiento DESC
                LIMIT :limite OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $filas = $stmt->fetchAll();
        foreach ($filas as &$fila) {
            $fila['idmovimiento'] = (int) $fila['idmovimiento'];
            $fila['idalmacenorigen'] = $fila['idalmacenorigen'] !== null ? (int) $fila['idalmacenorigen'] : null;
            $fila['idalmacendestino'] = $fila['idalmacendestino'] !== null ? (int) $fila['idalmacendestino'] : null;
            $fila['idproveedor'] = $fila['idproveedor'] !== null ? (int) $fila['idproveedor'] : null;
            $fila['idusuario'] = (int) $fila['idusuario'];
            $fila['totallineas'] = (int) $fila['totallineas'];
            $fila['totalunidades'] = (float) $fila['totalunidades'];
            $fila['totalcosto'] = (float) $fila['totalcosto'];
        }

        return [
            'filas' => $filas,
            'total' => $total,
        ];
    }

    public function obtenerMovimientoPorId(int $idMovimiento): ?array
    {
        $sql = 'SELECT m.idmovimiento, m.tipo, m.idalmacenorigen, m.idalmacendestino,
                       m.idproveedor, m.idusuario, m.motivo, m.fecha,
                       ao.nombre AS almacenorigen,
                       ad.nombre AS almacendestino,
                       pr.nombre AS proveedor,
                       u.nombre AS usuario,
                       u.usuario AS username
                FROM movimientos m
                LEFT JOIN almacenes ao ON ao.idalmacen = m.idalmacenorigen
                LEFT JOIN almacenes ad ON ad.idalmacen = m.idalmacendestino
                LEFT JOIN proveedores pr ON pr.idproveedor = m.idproveedor
                INNER JOIN usuarios u ON u.idusuario = m.idusuario
                WHERE m.idmovimiento = :id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idMovimiento]);
        $movimiento = $stmt->fetch();

        if (!$movimiento) {
            return null;
        }

        $movimiento['idmovimiento'] = (int) $movimiento['idmovimiento'];
        $movimiento['idalmacenorigen'] = $movimiento['idalmacenorigen'] !== null ? (int) $movimiento['idalmacenorigen'] : null;
        $movimiento['idalmacendestino'] = $movimiento['idalmacendestino'] !== null ? (int) $movimiento['idalmacendestino'] : null;
        $movimiento['idproveedor'] = $movimiento['idproveedor'] !== null ? (int) $movimiento['idproveedor'] : null;
        $movimiento['idusuario'] = (int) $movimiento['idusuario'];

        $sqlDet = 'SELECT d.idproducto, p.nombre AS producto, p.codigobarras, p.unidadmedida,
                          d.cantidad, d.costo,
                          ROUND(d.cantidad * d.costo, 2) AS subtotal
                   FROM detallemovimientos d
                   INNER JOIN productos p ON p.idproducto = d.idproducto
                   WHERE d.idmovimiento = :id
                   ORDER BY p.nombre ASC';

        $stmtDet = $this->pdo->prepare($sqlDet);
        $stmtDet->execute([':id' => $idMovimiento]);
        $detalles = $stmtDet->fetchAll();

        foreach ($detalles as &$det) {
            $det['idproducto'] = (int) $det['idproducto'];
            $det['cantidad'] = (float) $det['cantidad'];
            $det['costo'] = (float) $det['costo'];
            $det['subtotal'] = (float) $det['subtotal'];
        }

        $movimiento['detalles'] = $detalles;
        return $movimiento;
    }

    public function obtenerUnidadesProductos(array $idsProductos): array
    {
        $idsProductos = array_values(array_unique(array_map('intval', $idsProductos)));
        if ($idsProductos === []) {
            return [];
        }

        $marcadores = [];
        $params = [];
        foreach ($idsProductos as $indice => $idProducto) {
            $marcador = ':id' . $indice;
            $marcadores[] = $marcador;
            $params[$marcador] = $idProducto;
        }

        $stmt = $this->pdo->prepare(
            'SELECT idproducto, unidadmedida FROM productos WHERE idproducto IN (' . implode(', ', $marcadores) . ')'
        );
        $stmt->execute($params);
        $unidades = [];
        foreach ($stmt->fetchAll() as $fila) {
            $unidades[(int) $fila['idproducto']] = (string) ($fila['unidadmedida'] ?? '');
        }
        return $unidades;
    }

    public function registrarMovimiento(
        string $tipo,
        ?int $idAlmacenOrigen,
        ?int $idAlmacenDestino,
        ?int $idProveedor,
        int $idUsuario,
        ?string $motivo,
        array $lineas
    ): int {
        if ($tipo === 'transferencia' && $idAlmacenOrigen === $idAlmacenDestino) {
            throw new DomainException('El almacén de origen y destino deben ser distintos');
        }
        $this->pdo->beginTransaction();

        try {
            $nombreOrigen = '';
            $nombreDestino = '';

            if ($idAlmacenOrigen !== null) {
                $stmtAlm = $this->pdo->prepare('SELECT idalmacen, nombre, activo FROM almacenes WHERE idalmacen = :id LIMIT 1');
                $stmtAlm->execute([':id' => $idAlmacenOrigen]);
                $alm = $stmtAlm->fetch();
                if (!$alm || (int) $alm['activo'] !== 1) {
                    throw new DomainException('El almacén de origen no existe o está inactivo');
                }
                $nombreOrigen = (string) $alm['nombre'];
            }

            if ($idAlmacenDestino !== null) {
                $stmtAlm = $this->pdo->prepare('SELECT idalmacen, nombre, activo FROM almacenes WHERE idalmacen = :id LIMIT 1');
                $stmtAlm->execute([':id' => $idAlmacenDestino]);
                $alm = $stmtAlm->fetch();
                if (!$alm || (int) $alm['activo'] !== 1) {
                    throw new DomainException('El almacén de destino no existe o está inactivo');
                }
                $nombreDestino = (string) $alm['nombre'];
            }

            if ($idProveedor !== null) {
                $stmtProv = $this->pdo->prepare('SELECT idproveedor, activo FROM proveedores WHERE idproveedor = :id LIMIT 1');
                $stmtProv->execute([':id' => $idProveedor]);
                $prov = $stmtProv->fetch();
                if (!$prov || (int) $prov['activo'] !== 1) {
                    throw new DomainException('El proveedor seleccionado no existe o está inactivo');
                }
            }

            // Consolidar cantidades en milésimas enteras para preservar DECIMAL(12,3).
            $consolidadas = [];
            foreach ($lineas as $linea) {
                $idProd = (int) $linea['idproducto'];
                $cant = $this->aMiliunidades($linea['cantidad']);
                if (!isset($consolidadas[$idProd])) {
                    $consolidadas[$idProd] = 0;
                }
                $consolidadas[$idProd] += $cant;
                if ($consolidadas[$idProd] > 999999999999) {
                    throw new DomainException("La cantidad consolidada del producto {$idProd} excede el máximo permitido");
                }
            }
            ksort($consolidadas, SORT_NUMERIC);

            // Validar productos activos y obtener su costo vigente
            $productosInfo = [];
            $stmtProd = $this->pdo->prepare('SELECT idproducto, nombre, costo, activo FROM productos WHERE idproducto = :id LIMIT 1');
            foreach ($consolidadas as $idProd => $cant) {
                $stmtProd->execute([':id' => $idProd]);
                $prod = $stmtProd->fetch();
                if (!$prod || (int) $prod['activo'] !== 1) {
                    throw new DomainException("Uno de los productos seleccionados (ID {$idProd}) no existe o está inactivo");
                }
                $productosInfo[$idProd] = [
                    'nombre' => (string) $prod['nombre'],
                    'costo' => (string) $prod['costo'],
                ];
            }

            // Bloquear existencias en orden determinístico (idproducto, idalmacen) para evitar deadlocks
            $paresBloqueo = [];
            foreach (array_keys($consolidadas) as $idProd) {
                if ($idAlmacenOrigen !== null) {
                    $paresBloqueo[] = [$idProd, $idAlmacenOrigen];
                }
                if ($idAlmacenDestino !== null) {
                    $paresBloqueo[] = [$idProd, $idAlmacenDestino];
                }
            }

            usort($paresBloqueo, static function (array $a, array $b): int {
                return ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]);
            });

            $stockActual = [];
            $stmtLock = $this->pdo->prepare(
                'SELECT cantidad FROM existencias WHERE idproducto = :idproducto AND idalmacen = :idalmacen FOR UPDATE'
            );

            foreach ($paresBloqueo as [$idProd, $idAlm]) {
                $clave = "{$idProd}_{$idAlm}";
                if (isset($stockActual[$clave])) {
                    continue;
                }
                $stmtLock->execute([
                    ':idproducto' => $idProd,
                    ':idalmacen' => $idAlm,
                ]);
                $filaStock = $stmtLock->fetch();
                $stockActual[$clave] = $filaStock ? $this->aMiliunidades($filaStock['cantidad']) : 0;
            }

            // Verificar existencias suficientes en salidas y transferencias
            if ($tipo === 'salida' || $tipo === 'transferencia') {
                foreach ($consolidadas as $idProd => $cantPedida) {
                    $disponible = $stockActual["{$idProd}_{$idAlmacenOrigen}"] ?? 0.0;
                    if ($disponible < $cantPedida) {
                        $dispTxt = $this->formatearMiliunidades($disponible);
                        $pedTxt = $this->formatearMiliunidades($cantPedida);
                        $nombreProd = $productosInfo[$idProd]['nombre'];
                        throw new DomainException(
                            "{$nombreOrigen}: quedan {$dispTxt} de {$nombreProd}, pediste {$pedTxt}"
                        );
                    }
                }
            }

            if ($tipo === 'entrada' || $tipo === 'transferencia') {
                foreach ($consolidadas as $idProd => $cantidad) {
                    $actual = $stockActual["{$idProd}_{$idAlmacenDestino}"] ?? 0;
                    if ($actual + $cantidad > 999999999999) {
                        throw new DomainException("La existencia resultante del producto {$idProd} excede el máximo permitido");
                    }
                }
            }

            // Insertar encabezado del movimiento
            $sqlMov = 'INSERT INTO movimientos
                         (tipo, idalmacenorigen, idalmacendestino, idproveedor, idusuario, motivo)
                       VALUES
                         (:tipo, :origen, :destino, :proveedor, :usuario, :motivo)';
            $stmtMov = $this->pdo->prepare($sqlMov);
            $stmtMov->execute([
                ':tipo' => $tipo,
                ':origen' => $idAlmacenOrigen,
                ':destino' => $idAlmacenDestino,
                ':proveedor' => $idProveedor,
                ':usuario' => $idUsuario,
                ':motivo' => $motivo,
            ]);
            $idMovimiento = (int) $this->pdo->lastInsertId();

            // Insertar detalles y actualizar existencias
            $stmtDet = $this->pdo->prepare(
                'INSERT INTO detallemovimientos (idmovimiento, idproducto, cantidad, costo)
                 VALUES (:idmovimiento, :idproducto, :cantidad, :costo)'
            );

            $stmtRestar = $this->pdo->prepare(
                'UPDATE existencias
                 SET cantidad = cantidad - :cantidad
                 WHERE idproducto = :idproducto AND idalmacen = :idalmacen'
            );

            $stmtSumar = $this->pdo->prepare(
                'INSERT INTO existencias (idproducto, idalmacen, cantidad)
                 VALUES (:idproducto, :idalmacen, :cantidad_ins)
                 ON DUPLICATE KEY UPDATE cantidad = cantidad + :cantidad_upd'
            );

            foreach ($consolidadas as $idProd => $cant) {
                $stmtDet->execute([
                    ':idmovimiento' => $idMovimiento,
                    ':idproducto' => $idProd,
                    ':cantidad' => $this->formatearMiliunidades($cant),
                    ':costo' => $productosInfo[$idProd]['costo'],
                ]);

                if ($tipo === 'salida' || $tipo === 'transferencia') {
                    $stmtRestar->execute([
                        ':cantidad' => $this->formatearMiliunidades($cant),
                        ':idproducto' => $idProd,
                        ':idalmacen' => $idAlmacenOrigen,
                    ]);
                }

                if ($tipo === 'entrada' || $tipo === 'transferencia') {
                    $stmtSumar->execute([
                        ':idproducto' => $idProd,
                        ':idalmacen' => $idAlmacenDestino,
                        ':cantidad_ins' => $this->formatearMiliunidades($cant),
                        ':cantidad_upd' => $this->formatearMiliunidades($cant),
                    ]);
                }
            }

            $this->pdo->commit();
            return $idMovimiento;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function aMiliunidades(mixed $valor): int
    {
        $decimal = Entrada::decimal($valor, 3);
        if ($decimal === null) {
            throw new DomainException('Cantidad decimal inválida');
        }
        [$entero, $fraccion] = explode('.', $decimal);
        return ((int) $entero * 1000) + (int) $fraccion;
    }

    private function formatearMiliunidades(int $valor): string
    {
        return intdiv($valor, 1000) . '.' . str_pad((string) ($valor % 1000), 3, '0', STR_PAD_LEFT);
    }
}