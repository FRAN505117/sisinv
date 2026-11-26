<?php

declare(strict_types=1);

namespace App\Dao;

use App\Core\Db;
use PDO;

class ReporteDAO
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Db::conectar();
    }

    public function obtenerDashboard(): array
    {
        // 1. Total de productos activos
        $productosActivos = (int) $this->pdo
            ->query('SELECT COUNT(*) FROM productos WHERE activo = 1')
            ->fetchColumn();

        // 2. Valorización total del inventario activo
        $sqlValor = 'SELECT COALESCE(SUM(e.cantidad), 0) AS totalunidades,
                            COALESCE(SUM(e.cantidad * p.costo), 0) AS valorcosto,
                            COALESCE(SUM(e.cantidad * p.precio), 0) AS valorprecio
                     FROM existencias e
                     INNER JOIN productos p ON p.idproducto = e.idproducto
                     INNER JOIN almacenes a ON a.idalmacen = e.idalmacen
                     WHERE p.activo = 1 AND a.activo = 1';
        $valRow = $this->pdo->query($sqlValor)->fetch() ?: [];

        $totalUnidades = round((float) ($valRow['totalunidades'] ?? 0), 3);
        $valorCosto = round((float) ($valRow['valorcosto'] ?? 0), 2);
        $valorPrecio = round((float) ($valRow['valorprecio'] ?? 0), 2);

        // 3. Conteo total de alertas bajo stock mínimo
        $sqlAlertasCount = 'SELECT COUNT(*)
                            FROM productos p
                            CROSS JOIN almacenes a
                            LEFT JOIN existencias e ON e.idproducto = p.idproducto AND e.idalmacen = a.idalmacen
                            WHERE p.activo = 1
                              AND a.activo = 1
                              AND p.stockminimo > 0
                              AND COALESCE(e.cantidad, 0) < p.stockminimo';
        $totalAlertas = (int) $this->pdo->query($sqlAlertasCount)->fetchColumn();

        // 4. Movimientos del mes en curso
        $sqlMes = 'SELECT m.tipo,
                          COUNT(DISTINCT m.idmovimiento) AS totalmovimientos,
                          COALESCE(SUM(d.cantidad), 0) AS totalunidades,
                          COALESCE(SUM(d.cantidad * d.costo), 0) AS totalcosto
                   FROM movimientos m
                   LEFT JOIN detallemovimientos d ON d.idmovimiento = m.idmovimiento
                   WHERE YEAR(m.fecha) = YEAR(CURDATE()) AND MONTH(m.fecha) = MONTH(CURDATE())
                   GROUP BY m.tipo';
        $resumenMes = [
            'entrada' => ['movimientos' => 0, 'unidades' => 0.0, 'costo' => 0.0],
            'salida' => ['movimientos' => 0, 'unidades' => 0.0, 'costo' => 0.0],
            'transferencia' => ['movimientos' => 0, 'unidades' => 0.0, 'costo' => 0.0],
        ];
        foreach ($this->pdo->query($sqlMes)->fetchAll() as $fila) {
            $t = (string) $fila['tipo'];
            if (isset($resumenMes[$t])) {
                $resumenMes[$t] = [
                    'movimientos' => (int) $fila['totalmovimientos'],
                    'unidades' => round((float) $fila['totalunidades'], 3),
                    'costo' => round((float) $fila['totalcosto'], 2),
                ];
            }
        }

        // 5. Desglose por almacén (solo artículos activos)
        $sqlAlmacenes = 'SELECT a.idalmacen, a.nombre, a.ubicacion, a.activo,
                                COUNT(DISTINCT CASE WHEN p.idproducto IS NOT NULL AND e.cantidad > 0 THEN e.idproducto END) AS productosconstock,
                                COALESCE(SUM(CASE WHEN p.idproducto IS NOT NULL THEN e.cantidad ELSE 0 END), 0) AS totalunidades,
                                COALESCE(SUM(e.cantidad * p.costo), 0) AS valorcosto,
                                COALESCE(SUM(e.cantidad * p.precio), 0) AS valorprecio
                         FROM almacenes a
                         LEFT JOIN existencias e ON e.idalmacen = a.idalmacen
                         LEFT JOIN productos p ON p.idproducto = e.idproducto AND p.activo = 1
                         GROUP BY a.idalmacen, a.nombre, a.ubicacion, a.activo
                         ORDER BY a.idalmacen ASC';
        $porAlmacen = $this->pdo->query($sqlAlmacenes)->fetchAll();
        foreach ($porAlmacen as &$alm) {
            $alm['idalmacen'] = (int) $alm['idalmacen'];
            $alm['activo'] = (int) $alm['activo'];
            $alm['productosconstock'] = (int) $alm['productosconstock'];
            $alm['totalunidades'] = round((float) $alm['totalunidades'], 3);
            $alm['valorcosto'] = round((float) $alm['valorcosto'], 2);
            $alm['valorprecio'] = round((float) $alm['valorprecio'], 2);
        }

        // 6. Top 10 alertas de stock bajo mínimo
        $sqlAlertas = 'SELECT p.idproducto, p.nombre AS producto, p.codigobarras, p.unidadmedida,
                              p.stockminimo, a.idalmacen, a.nombre AS almacen,
                              COALESCE(e.cantidad, 0) AS cantidad,
                              (p.stockminimo - COALESCE(e.cantidad, 0)) AS faltante
                       FROM productos p
                       CROSS JOIN almacenes a
                       LEFT JOIN existencias e ON e.idproducto = p.idproducto AND e.idalmacen = a.idalmacen
                       WHERE p.activo = 1
                         AND a.activo = 1
                         AND p.stockminimo > 0
                         AND COALESCE(e.cantidad, 0) < p.stockminimo
                       ORDER BY faltante DESC, p.nombre ASC
                       LIMIT 10';
        $alertas = $this->pdo->query($sqlAlertas)->fetchAll();
        foreach ($alertas as &$al) {
            $al['idproducto'] = (int) $al['idproducto'];
            $al['idalmacen'] = (int) $al['idalmacen'];
            $al['stockminimo'] = round((float) $al['stockminimo'], 3);
            $al['cantidad'] = round((float) $al['cantidad'], 3);
            $al['faltante'] = round((float) $al['faltante'], 3);
        }

        // 7. Últimos 6 movimientos registrados
        $sqlUltimos = 'SELECT m.idmovimiento, m.tipo, m.fecha, m.motivo,
                              ao.nombre AS almacenorigen,
                              ad.nombre AS almacendestino,
                              u.usuario AS username,
                              COALESCE(SUM(d.cantidad), 0) AS totalunidades,
                              COALESCE(SUM(d.cantidad * d.costo), 0) AS totalcosto
                       FROM movimientos m
                       LEFT JOIN almacenes ao ON ao.idalmacen = m.idalmacenorigen
                       LEFT JOIN almacenes ad ON ad.idalmacen = m.idalmacendestino
                       INNER JOIN usuarios u ON u.idusuario = m.idusuario
                       LEFT JOIN detallemovimientos d ON d.idmovimiento = m.idmovimiento
                       GROUP BY m.idmovimiento, m.tipo, m.fecha, m.motivo, ao.nombre, ad.nombre, u.usuario
                       ORDER BY m.fecha DESC, m.idmovimiento DESC
                       LIMIT 6';
        $ultimos = $this->pdo->query($sqlUltimos)->fetchAll();
        foreach ($ultimos as &$mov) {
            $mov['idmovimiento'] = (int) $mov['idmovimiento'];
            $mov['totalunidades'] = round((float) $mov['totalunidades'], 3);
            $mov['totalcosto'] = round((float) $mov['totalcosto'], 2);
        }

        // 8. Top 5 productos con mayor rotación en los últimos 30 días
        $sqlTop = 'SELECT p.idproducto, p.nombre AS producto, p.unidadmedida,
                          COUNT(DISTINCT m.idmovimiento) AS movimientos,
                          COALESCE(SUM(d.cantidad), 0) AS unidadesmovidas
                   FROM detallemovimientos d
                   INNER JOIN movimientos m ON m.idmovimiento = d.idmovimiento
                   INNER JOIN productos p ON p.idproducto = d.idproducto
                   WHERE m.fecha >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                   GROUP BY p.idproducto, p.nombre, p.unidadmedida
                   ORDER BY unidadesmovidas DESC
                   LIMIT 5';
        $topProductos = $this->pdo->query($sqlTop)->fetchAll();
        foreach ($topProductos as &$tp) {
            $tp['idproducto'] = (int) $tp['idproducto'];
            $tp['movimientos'] = (int) $tp['movimientos'];
            $tp['unidadesmovidas'] = round((float) $tp['unidadesmovidas'], 3);
        }

        return [
            'kpis' => [
                'productosactivos' => $productosActivos,
                'totalunidades' => $totalUnidades,
                'valorcosto' => $valorCosto,
                'valorprecio' => $valorPrecio,
                'utilidadpotencial' => round($valorPrecio - $valorCosto, 2),
                'alertasbajostock' => $totalAlertas,
            ],
            'resumenmes' => $resumenMes,
            'poralmacen' => $porAlmacen,
            'alertas' => $alertas,
            'ultimosmovimientos' => $ultimos,
            'topproductos' => $topProductos,
        ];
    }

    public function reporteExistencias(?int $idAlmacen = null, ?int $idCategoria = null, bool $soloBajo = false): array
    {
        $condiciones = ['p.activo = 1', 'a.activo = 1'];
        $params = [];

        if ($idAlmacen !== null && $idAlmacen > 0) {
            $condiciones[] = 'a.idalmacen = :idalmacen';
            $params[':idalmacen'] = $idAlmacen;
        }

        if ($idCategoria !== null && $idCategoria > 0) {
            $condiciones[] = 'p.idcategoria = :idcategoria';
            $params[':idcategoria'] = $idCategoria;
        }

        if ($soloBajo) {
            $condiciones[] = 'p.stockminimo > 0 AND COALESCE(e.cantidad, 0) < p.stockminimo';
        }

        $where = 'WHERE ' . implode(' AND ', $condiciones);

        $sql = "SELECT p.idproducto, p.codigobarras, p.nombre AS producto, p.unidadmedida,
                       p.costo, p.precio, p.stockminimo,
                       c.nombre AS categoria,
                       a.idalmacen, a.nombre AS almacen,
                       COALESCE(e.cantidad, 0) AS cantidad
                FROM productos p
                CROSS JOIN almacenes a
                INNER JOIN categorias c ON c.idcategoria = p.idcategoria
                LEFT JOIN existencias e ON e.idproducto = p.idproducto AND e.idalmacen = a.idalmacen
                {$where}
                ORDER BY a.idalmacen ASC, c.nombre ASC, p.nombre ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll();

        $totalUnidades = 0.0;
        $totalCosto = 0.0;
        $totalVenta = 0.0;
        $conteoBajo = 0;

        foreach ($filas as $idx => &$fila) {
            $cant = round((float) $fila['cantidad'], 3);
            $costo = round((float) $fila['costo'], 2);
            $precio = round((float) $fila['precio'], 2);
            $min = round((float) $fila['stockminimo'], 3);
            $valCosto = round($cant * $costo, 2);
            $valVenta = round($cant * $precio, 2);
            $bajo = ($min > 0 && $cant < $min);

            if ($bajo) {
                $conteoBajo++;
            }

            $totalUnidades = round($totalUnidades + $cant, 3);
            $totalCosto = round($totalCosto + $valCosto, 2);
            $totalVenta = round($totalVenta + $valVenta, 2);

            $fila['clave'] = "{$fila['idproducto']}_{$fila['idalmacen']}_{$idx}";
            $fila['idproducto'] = (int) $fila['idproducto'];
            $fila['idalmacen'] = (int) $fila['idalmacen'];
            $fila['cantidad'] = $cant;
            $fila['costo'] = $costo;
            $fila['precio'] = $precio;
            $fila['stockminimo'] = $min;
            $fila['valorcosto'] = $valCosto;
            $fila['valorventa'] = $valVenta;
            $fila['estado'] = $bajo ? 'Bajo mínimo' : 'Normal';
            $fila['esbajo'] = $bajo ? 1 : 0;
        }

        return [
            'filas' => $filas,
            'totales' => [
                'registros' => count($filas),
                'unidades' => $totalUnidades,
                'valorcosto' => $totalCosto,
                'valorventa' => $totalVenta,
                'bajominimo' => $conteoBajo,
            ],
        ];
    }

    public function reporteMovimientos(
        string $tipo = '',
        ?int $idAlmacen = null,
        string $desde = '',
        string $hasta = ''
    ): array {
        $condiciones = [];
        $params = [];

        if (in_array($tipo, ['entrada', 'salida', 'transferencia'], true)) {
            $condiciones[] = 'm.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }

        if ($idAlmacen !== null && $idAlmacen > 0) {
            $condiciones[] = '(m.idalmacenorigen = :idalmacen1 OR m.idalmacendestino = :idalmacen2)';
            $params[':idalmacen1'] = $idAlmacen;
            $params[':idalmacen2'] = $idAlmacen;
        }

        if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $condiciones[] = 'm.fecha >= :desde';
            $params[':desde'] = $desde . ' 00:00:00';
        }

        if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $condiciones[] = 'm.fecha <= :hasta';
            $params[':hasta'] = $hasta . ' 23:59:59';
        }

        $where = count($condiciones) > 0 ? 'WHERE ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT m.idmovimiento, m.tipo, m.fecha, m.motivo,
                       ao.nombre AS almacenorigen,
                       ad.nombre AS almacendestino,
                       pr.nombre AS proveedor,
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
                LIMIT 1000";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll();

        $totalUnidades = 0.0;
        $totalCosto = 0.0;

        foreach ($filas as &$fila) {
            $unid = round((float) $fila['totalunidades'], 3);
            $costo = round((float) $fila['totalcosto'], 2);

            $totalUnidades = round($totalUnidades + $unid, 3);
            $totalCosto = round($totalCosto + $costo, 2);

            $fila['idmovimiento'] = (int) $fila['idmovimiento'];
            $fila['totallineas'] = (int) $fila['totallineas'];
            $fila['totalunidades'] = $unid;
            $fila['totalcosto'] = $costo;
        }

        return [
            'filas' => $filas,
            'totales' => [
                'registros' => count($filas),
                'unidades' => $totalUnidades,
                'valorcosto' => $totalCosto,
            ],
        ];
    }

    public function reporteBajoStock(?int $idAlmacen = null, ?int $idCategoria = null): array
    {
        $condiciones = [
            'p.activo = 1',
            'a.activo = 1',
            'p.stockminimo > 0',
            'COALESCE(e.cantidad, 0) < p.stockminimo',
        ];
        $params = [];

        if ($idAlmacen !== null && $idAlmacen > 0) {
            $condiciones[] = 'a.idalmacen = :idalmacen';
            $params[':idalmacen'] = $idAlmacen;
        }

        if ($idCategoria !== null && $idCategoria > 0) {
            $condiciones[] = 'p.idcategoria = :idcategoria';
            $params[':idcategoria'] = $idCategoria;
        }

        $where = 'WHERE ' . implode(' AND ', $condiciones);

        $sql = "SELECT p.idproducto, p.codigobarras, p.nombre AS producto, p.unidadmedida,
                       p.costo, p.stockminimo, p.stockmaximo,
                       c.nombre AS categoria,
                       pr.nombre AS proveedor,
                       a.idalmacen, a.nombre AS almacen,
                       COALESCE(e.cantidad, 0) AS cantidad
                FROM productos p
                INNER JOIN categorias c ON c.idcategoria = p.idcategoria
                LEFT JOIN proveedores pr ON pr.idproveedor = p.idproveedor
                CROSS JOIN almacenes a
                LEFT JOIN existencias e ON e.idproducto = p.idproducto AND e.idalmacen = a.idalmacen
                {$where}
                ORDER BY (p.stockminimo - COALESCE(e.cantidad, 0)) DESC, a.idalmacen ASC, p.nombre ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll();

        $totalFaltante = 0.0;
        $totalSugerido = 0.0;
        $inversionEstimada = 0.0;

        foreach ($filas as $idx => &$fila) {
            $cant = round((float) $fila['cantidad'], 3);
            $min = round((float) $fila['stockminimo'], 3);
            $max = round((float) $fila['stockmaximo'], 3);
            $costo = round((float) $fila['costo'], 2);

            $faltante = round(max(0, $min - $cant), 3);
            $sugerido = $max > $cant ? round($max - $cant, 3) : $faltante;
            $inversion = round($sugerido * $costo, 2);

            $totalFaltante = round($totalFaltante + $faltante, 3);
            $totalSugerido = round($totalSugerido + $sugerido, 3);
            $inversionEstimada = round($inversionEstimada + $inversion, 2);

            $fila['clave'] = "{$fila['idproducto']}_{$fila['idalmacen']}_{$idx}";
            $fila['idproducto'] = (int) $fila['idproducto'];
            $fila['idalmacen'] = (int) $fila['idalmacen'];
            $fila['cantidad'] = $cant;
            $fila['stockminimo'] = $min;
            $fila['stockmaximo'] = $max;
            $fila['costo'] = $costo;
            $fila['faltante'] = $faltante;
            $fila['sugerido'] = $sugerido;
            $fila['inversion'] = $inversion;
        }

        return [
            'filas' => $filas,
            'totales' => [
                'registros' => count($filas),
                'faltante' => $totalFaltante,
                'sugerido' => $totalSugerido,
                'inversion' => $inversionEstimada,
            ],
        ];
    }
}