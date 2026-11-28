<?php

declare(strict_types=1);

namespace App\Dao;

use App\Core\Db;
use DomainException;
use App\Models\Producto;
use PDO;

class CatalogoDAO
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Db::conectar();
    }

    // ==================== CATEGORÍAS ====================

    public function listarCategorias(): array
    {
        $sql = 'SELECT c.idcategoria, c.nombre, c.descripcion,
                       COUNT(p.idproducto) AS totalproductos
                FROM categorias c
                LEFT JOIN productos p ON p.idcategoria = c.idcategoria
                GROUP BY c.idcategoria, c.nombre, c.descripcion
                ORDER BY c.nombre ASC';

        $filas = $this->pdo->query($sql)->fetchAll();
        foreach ($filas as &$fila) {
            $fila['idcategoria'] = (int) $fila['idcategoria'];
            $fila['totalproductos'] = (int) $fila['totalproductos'];
        }
        return $filas;
    }

    public function buscarCategoriaPorId(int $idCategoria): ?array
    {
        $stmt = $this->pdo->prepare('SELECT idcategoria, nombre, descripcion FROM categorias WHERE idcategoria = :id LIMIT 1');
        $stmt->execute([':id' => $idCategoria]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crearCategoria(string $nombre, ?string $descripcion): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (:nombre, :descripcion)');
        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarCategoria(int $idCategoria, string $nombre, ?string $descripcion): void
    {
        $stmt = $this->pdo->prepare('UPDATE categorias SET nombre = :nombre, descripcion = :descripcion WHERE idcategoria = :id');
        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
            ':id' => $idCategoria,
        ]);
    }

    public function contarProductosPorCategoria(int $idCategoria): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM productos WHERE idcategoria = :id');
        $stmt->execute([':id' => $idCategoria]);
        return (int) $stmt->fetchColumn();
    }

    public function eliminarCategoria(int $idCategoria): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM categorias WHERE idcategoria = :id');
        $stmt->execute([':id' => $idCategoria]);
    }

    // ==================== ALMACENES ====================

    public function listarAlmacenes(): array
    {
        $sql = 'SELECT a.idalmacen, a.nombre, a.ubicacion, a.activo,
                       COALESCE(SUM(e.cantidad), 0) AS stocktotal
                FROM almacenes a
                LEFT JOIN existencias e ON e.idalmacen = a.idalmacen
                GROUP BY a.idalmacen, a.nombre, a.ubicacion, a.activo
                ORDER BY a.idalmacen ASC';

        $filas = $this->pdo->query($sql)->fetchAll();
        foreach ($filas as &$fila) {
            $fila['idalmacen'] = (int) $fila['idalmacen'];
            $fila['activo'] = (int) $fila['activo'];
            $fila['stocktotal'] = (string) $fila['stocktotal'];
        }
        return $filas;
    }

    public function buscarAlmacenPorId(int $idAlmacen): ?array
    {
        $stmt = $this->pdo->prepare('SELECT idalmacen, nombre, ubicacion, activo FROM almacenes WHERE idalmacen = :id LIMIT 1');
        $stmt->execute([':id' => $idAlmacen]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crearAlmacen(string $nombre, ?string $ubicacion, int $activo = 1): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO almacenes (nombre, ubicacion, activo) VALUES (:nombre, :ubicacion, :activo)');
        $stmt->execute([
            ':nombre' => $nombre,
            ':ubicacion' => $ubicacion,
            ':activo' => $activo,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarAlmacen(int $idAlmacen, string $nombre, ?string $ubicacion, int $activo): void
    {
        if ($activo === 0 && $this->sumarExistenciasAlmacen($idAlmacen) > 0) {
            throw new DomainException('No se puede desactivar el almacén porque tiene existencias mayores a cero');
        }

        $stmt = $this->pdo->prepare('UPDATE almacenes SET nombre = :nombre, ubicacion = :ubicacion, activo = :activo WHERE idalmacen = :id');
        $stmt->execute([
            ':nombre' => $nombre,
            ':ubicacion' => $ubicacion,
            ':activo' => $activo,
            ':id' => $idAlmacen,
        ]);
    }

    public function sumarExistenciasAlmacen(int $idAlmacen): float
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM existencias WHERE idalmacen = :id');
        $stmt->execute([':id' => $idAlmacen]);
        return (float) $stmt->fetchColumn();
    }

    public function contarMovimientosAlmacen(int $idAlmacen): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM movimientos WHERE idalmacenorigen = :id1 OR idalmacendestino = :id2');
        $stmt->execute([
            ':id1' => $idAlmacen,
            ':id2' => $idAlmacen,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function desactivarAlmacen(int $idAlmacen): void
    {
        $stmt = $this->pdo->prepare('UPDATE almacenes SET activo = 0 WHERE idalmacen = :id');
        $stmt->execute([':id' => $idAlmacen]);
    }

    public function eliminarAlmacen(int $idAlmacen): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM almacenes WHERE idalmacen = :id');
        $stmt->execute([':id' => $idAlmacen]);
    }

    // ==================== PROVEEDORES ====================

    public function listarProveedores(): array
    {
        $sql = 'SELECT pr.idproveedor, pr.nombre, pr.telefono, pr.direccion, pr.activo,
                       COUNT(DISTINCT p.idproducto) AS totalproductos
                FROM proveedores pr
                LEFT JOIN productos p ON p.idproveedor = pr.idproveedor
                GROUP BY pr.idproveedor, pr.nombre, pr.telefono, pr.direccion, pr.activo
                ORDER BY pr.nombre ASC';

        $filas = $this->pdo->query($sql)->fetchAll();
        foreach ($filas as &$fila) {
            $fila['idproveedor'] = (int) $fila['idproveedor'];
            $fila['activo'] = (int) $fila['activo'];
            $fila['totalproductos'] = (int) $fila['totalproductos'];
        }
        return $filas;
    }

    public function buscarProveedorPorId(int $idProveedor): ?array
    {
        $stmt = $this->pdo->prepare('SELECT idproveedor, nombre, telefono, direccion, activo FROM proveedores WHERE idproveedor = :id LIMIT 1');
        $stmt->execute([':id' => $idProveedor]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function existeProveedorPorNombre(string $nombre, ?int $exceptoId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM proveedores WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre))';
        if ($exceptoId !== null) {
            $sql .= ' AND idproveedor <> :excepto';
        }

        $stmt = $this->pdo->prepare($sql);
        $params = [':nombre' => $nombre];
        if ($exceptoId !== null) {
            $params[':excepto'] = $exceptoId;
        }
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function crearProveedor(string $nombre, ?string $telefono, ?string $direccion, int $activo = 1): int
    {
        $sql = 'INSERT INTO proveedores (nombre, telefono, direccion, activo)
                VALUES (:nombre, :telefono, :direccion, :activo)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':telefono' => $telefono,
            ':direccion' => $direccion,
            ':activo' => $activo,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarProveedor(int $idProveedor, string $nombre, ?string $telefono, ?string $direccion, int $activo): void
    {
        $sql = 'UPDATE proveedores
                SET nombre = :nombre, telefono = :telefono, direccion = :direccion, activo = :activo
                WHERE idproveedor = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':telefono' => $telefono,
            ':direccion' => $direccion,
            ':activo' => $activo,
            ':id' => $idProveedor,
        ]);
    }

    public function contarProductosPorProveedor(int $idProveedor): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM productos WHERE idproveedor = :id');
        $stmt->execute([':id' => $idProveedor]);
        return (int) $stmt->fetchColumn();
    }

    public function contarMovimientosPorProveedor(int $idProveedor): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM movimientos WHERE idproveedor = :id');
        $stmt->execute([':id' => $idProveedor]);
        return (int) $stmt->fetchColumn();
    }

    public function eliminarProveedor(int $idProveedor): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM proveedores WHERE idproveedor = :id');
        $stmt->execute([':id' => $idProveedor]);
    }

    // ==================== PRODUCTOS ====================

    public function listarProductos(
        string $q = '',
        ?int $idCategoria = null,
        ?int $activo = null,
        int $page = 1,
        int $limite = 10
    ): array {
        $condiciones = [];
        $params = [];

        if ($q !== '') {
            $condiciones[] = '(p.nombre LIKE :q1 OR p.codigobarras LIKE :q2)';
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
        }

        if ($idCategoria !== null && $idCategoria > 0) {
            $condiciones[] = 'p.idcategoria = :idcategoria';
            $params[':idcategoria'] = $idCategoria;
        }

        if ($activo !== null && ($activo === 0 || $activo === 1)) {
            $condiciones[] = 'p.activo = :activo';
            $params[':activo'] = $activo;
        }

        $where = count($condiciones) > 0 ? 'WHERE ' . implode(' AND ', $condiciones) : '';

        $sqlTotal = "SELECT COUNT(*) FROM productos p {$where}";
        $stmtTotal = $this->pdo->prepare($sqlTotal);
        $stmtTotal->execute($params);
        $total = (int) $stmtTotal->fetchColumn();

        $offset = max(0, ($page - 1) * $limite);

        $sql = "SELECT p.idproducto, p.idcategoria, p.idproveedor, p.nombre, p.codigobarras,
                       p.unidadmedida, p.costo, p.ganancia, p.precio, p.stockminimo, p.stockmaximo, p.activo,
                       c.nombre AS categoria,
                       pr.nombre AS proveedor,
                       COALESCE(ex.stocktotal, 0) AS stocktotal,
                       (
                         SELECT COUNT(*)
                         FROM almacenes a
                         LEFT JOIN existencias e ON e.idalmacen = a.idalmacen AND e.idproducto = p.idproducto
                         WHERE a.activo = 1
                           AND p.activo = 1
                           AND p.stockminimo > 0
                           AND COALESCE(e.cantidad, 0) < p.stockminimo
                       ) AS almacenesbajo
                FROM productos p
                INNER JOIN categorias c ON c.idcategoria = p.idcategoria
                LEFT JOIN proveedores pr ON pr.idproveedor = p.idproveedor
                LEFT JOIN (
                  SELECT idproducto, SUM(cantidad) AS stocktotal
                  FROM existencias
                  GROUP BY idproducto
                ) ex ON ex.idproducto = p.idproducto
                {$where}
                ORDER BY p.activo DESC, p.nombre ASC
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
            $fila['idproducto'] = (int) $fila['idproducto'];
            $fila['idcategoria'] = (int) $fila['idcategoria'];
            $fila['idproveedor'] = $fila['idproveedor'] !== null ? (int) $fila['idproveedor'] : null;
            $fila['costo'] = (string) $fila['costo'];
            $fila['ganancia'] = (string) $fila['ganancia'];
            $fila['precio'] = (string) $fila['precio'];
            $fila['stockminimo'] = (string) $fila['stockminimo'];
            $fila['stockmaximo'] = (string) $fila['stockmaximo'];
            $fila['activo'] = (int) $fila['activo'];
            $fila['stocktotal'] = (string) $fila['stocktotal'];
            $fila['almacenesbajo'] = (int) $fila['almacenesbajo'];
        }

        return [
            'filas' => $filas,
            'total' => $total,
        ];
    }

    public function buscarProductoPorId(int $idProducto): ?array
    {
        $sql = 'SELECT idproducto, idcategoria, idproveedor, nombre, codigobarras,
                       unidadmedida, costo, ganancia, precio, stockminimo, stockmaximo, activo
                FROM productos
                WHERE idproducto = :id
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idProducto]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crearProducto(Producto $p): int
    {
        $sql = 'INSERT INTO productos
                  (idcategoria, idproveedor, nombre, codigobarras, unidadmedida,
                   costo, ganancia, precio, stockminimo, stockmaximo, activo)
                VALUES
                  (:idcategoria, :idproveedor, :nombre, :codigobarras, :unidadmedida,
                   :costo, :ganancia, :precio, :stockminimo, :stockmaximo, :activo)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':idcategoria' => $p->idcategoria,
            ':idproveedor' => $p->idproveedor,
            ':nombre' => $p->nombre,
            ':codigobarras' => $p->codigobarras,
            ':unidadmedida' => $p->unidadmedida,
            ':costo' => $p->costo,
            ':ganancia' => $p->ganancia,
            ':precio' => $p->precio,
            ':stockminimo' => $p->stockminimo,
            ':stockmaximo' => $p->stockmaximo,
            ':activo' => $p->activo,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarProducto(Producto $p): void
    {
        $sql = 'UPDATE productos
                SET idcategoria = :idcategoria,
                    idproveedor = :idproveedor,
                    nombre = :nombre,
                    codigobarras = :codigobarras,
                    unidadmedida = :unidadmedida,
                    costo = :costo,
                    ganancia = :ganancia,
                    precio = :precio,
                    stockminimo = :stockminimo,
                    stockmaximo = :stockmaximo,
                    activo = :activo
                WHERE idproducto = :idproducto';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':idcategoria' => $p->idcategoria,
            ':idproveedor' => $p->idproveedor,
            ':nombre' => $p->nombre,
            ':codigobarras' => $p->codigobarras,
            ':unidadmedida' => $p->unidadmedida,
            ':costo' => $p->costo,
            ':ganancia' => $p->ganancia,
            ':precio' => $p->precio,
            ':stockminimo' => $p->stockminimo,
            ':stockmaximo' => $p->stockmaximo,
            ':activo' => $p->activo,
            ':idproducto' => $p->idproducto,
        ]);
    }

    public function contarMovimientosProducto(int $idProducto): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM detallemovimientos WHERE idproducto = :id');
        $stmt->execute([':id' => $idProducto]);
        return (int) $stmt->fetchColumn();
    }

    public function sumarExistenciasProducto(int $idProducto): float
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM existencias WHERE idproducto = :id');
        $stmt->execute([':id' => $idProducto]);
        return (float) $stmt->fetchColumn();
    }

    public function desactivarProducto(int $idProducto): void
    {
        $stmt = $this->pdo->prepare('UPDATE productos SET activo = 0 WHERE idproducto = :id');
        $stmt->execute([':id' => $idProducto]);
    }

    public function eliminarProducto(int $idProducto): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM productos WHERE idproducto = :id');
        $stmt->execute([':id' => $idProducto]);
    }

    public function obtenerExistenciasProducto(int $idProducto): array
    {
        $sql = 'SELECT a.idalmacen, a.nombre AS almacen, a.ubicacion, a.activo,
                       COALESCE(e.cantidad, 0) AS cantidad
                FROM almacenes a
                LEFT JOIN existencias e ON e.idalmacen = a.idalmacen AND e.idproducto = :id
                ORDER BY a.idalmacen ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idProducto]);
        $filas = $stmt->fetchAll();

        foreach ($filas as &$fila) {
            $fila['idalmacen'] = (int) $fila['idalmacen'];
            $fila['activo'] = (int) $fila['activo'];
            $fila['cantidad'] = (string) $fila['cantidad'];
        }

        return $filas;
    }
}