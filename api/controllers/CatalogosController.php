<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\CatalogoDAO;
use App\Helpers\Respuesta;
use App\Models\Producto;
use PDOException;

class CatalogosController
{
    // ==================== CATEGORÍAS ====================

    public function listarCategorias(): void
    {
        $dao = new CatalogoDAO();
        Respuesta::ok($dao->listarCategorias());
    }

    public function crearCategoria(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            Respuesta::error('El nombre de la categoría debe tener al menos 2 caracteres', 422);
        }

        $dao = new CatalogoDAO();
        try {
            $id = $dao->crearCategoria($nombre, $descripcion !== '' ? $descripcion : null);
            Respuesta::ok(['idcategoria' => $id], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe una categoría con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function actualizarCategoria(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de categoría inválido', 400);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarCategoriaPorId($id)) {
            Respuesta::error('Categoría no encontrada', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            Respuesta::error('El nombre de la categoría debe tener al menos 2 caracteres', 422);
        }

        try {
            $dao->actualizarCategoria($id, $nombre, $descripcion !== '' ? $descripcion : null);
            Respuesta::ok(['mensaje' => 'Categoría actualizada']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe otra categoría con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function eliminarCategoria(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de categoría inválido', 400);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarCategoriaPorId($id)) {
            Respuesta::error('Categoría no encontrada', 404);
        }

        if ($dao->contarProductosPorCategoria($id) > 0) {
            Respuesta::error('No se puede eliminar la categoría porque tiene productos asociados', 409);
        }

        $dao->eliminarCategoria($id);
        Respuesta::ok(['mensaje' => 'Categoría eliminada']);
    }

    // ==================== ALMACENES ====================

    public function listarAlmacenes(): void
    {
        $dao = new CatalogoDAO();
        Respuesta::ok($dao->listarAlmacenes());
    }

    public function crearAlmacen(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $ubicacion = trim((string) ($entrada['ubicacion'] ?? ''));
        $activo = isset($entrada['activo']) ? ((int) $entrada['activo'] === 1 ? 1 : 0) : 1;

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            Respuesta::error('El nombre del almacén debe tener al menos 2 caracteres', 422);
        }

        $dao = new CatalogoDAO();
        try {
            $id = $dao->crearAlmacen($nombre, $ubicacion !== '' ? $ubicacion : null, $activo);
            Respuesta::ok(['idalmacen' => $id], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe un almacén con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function actualizarAlmacen(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de almacén inválido', 400);
        }

        $dao = new CatalogoDAO();
        $existente = $dao->buscarAlmacenPorId($id);
        if (!$existente) {
            Respuesta::error('Almacén no encontrado', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $ubicacion = trim((string) ($entrada['ubicacion'] ?? ''));
        $activo = isset($entrada['activo']) ? ((int) $entrada['activo'] === 1 ? 1 : 0) : 1;

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            Respuesta::error('El nombre del almacén debe tener al menos 2 caracteres', 422);
        }

        if ($activo === 0 && $dao->sumarExistenciasAlmacen($id) > 0) {
            Respuesta::error('No se puede desactivar el almacén porque tiene existencias mayores a cero', 409);
        }

        try {
            $dao->actualizarAlmacen($id, $nombre, $ubicacion !== '' ? $ubicacion : null, $activo);
            Respuesta::ok(['mensaje' => 'Almacén actualizado']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe otro almacén con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function eliminarAlmacen(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de almacén inválido', 400);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarAlmacenPorId($id)) {
            Respuesta::error('Almacén no encontrado', 404);
        }

        if ($dao->sumarExistenciasAlmacen($id) > 0) {
            Respuesta::error('No se puede eliminar ni desactivar el almacén porque tiene existencias mayores a cero', 409);
        }

        if ($dao->contarMovimientosAlmacen($id) > 0) {
            $dao->desactivarAlmacen($id);
            Respuesta::ok(['mensaje' => 'El almacén tiene historial de movimientos y fue desactivado']);
        }

        $dao->eliminarAlmacen($id);
        Respuesta::ok(['mensaje' => 'Almacén eliminado']);
    }

    // ==================== PROVEEDORES ====================

    public function listarProveedores(): void
    {
        $dao = new CatalogoDAO();
        Respuesta::ok($dao->listarProveedores());
    }

    public function crearProveedor(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $telefono = trim((string) ($entrada['telefono'] ?? ''));
        $direccion = trim((string) ($entrada['direccion'] ?? ''));
        $activo = isset($entrada['activo']) ? ((int) $entrada['activo'] === 1 ? 1 : 0) : 1;

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            Respuesta::error('El nombre del proveedor debe tener al menos 2 caracteres', 422);
        }

        $dao = new CatalogoDAO();
        $id = $dao->crearProveedor(
            $nombre,
            $telefono !== '' ? $telefono : null,
            $direccion !== '' ? $direccion : null,
            $activo
        );
        Respuesta::ok(['idproveedor' => $id], 201);
    }

    public function actualizarProveedor(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de proveedor inválido', 400);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarProveedorPorId($id)) {
            Respuesta::error('Proveedor no encontrado', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $telefono = trim((string) ($entrada['telefono'] ?? ''));
        $direccion = trim((string) ($entrada['direccion'] ?? ''));
        $activo = isset($entrada['activo']) ? ((int) $entrada['activo'] === 1 ? 1 : 0) : 1;

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            Respuesta::error('El nombre del proveedor debe tener al menos 2 caracteres', 422);
        }

        $dao->actualizarProveedor(
            $id,
            $nombre,
            $telefono !== '' ? $telefono : null,
            $direccion !== '' ? $direccion : null,
            $activo
        );
        Respuesta::ok(['mensaje' => 'Proveedor actualizado']);
    }

    public function eliminarProveedor(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de proveedor inválido', 400);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarProveedorPorId($id)) {
            Respuesta::error('Proveedor no encontrado', 404);
        }

        if ($dao->contarProductosPorProveedor($id) > 0 || $dao->contarMovimientosPorProveedor($id) > 0) {
            Respuesta::error('No se puede eliminar el proveedor porque tiene productos o movimientos asociados', 409);
        }

        $dao->eliminarProveedor($id);
        Respuesta::ok(['mensaje' => 'Proveedor eliminado']);
    }

    // ==================== PRODUCTOS ====================

    public function listarProductos(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $idCategoria = isset($_GET['idcategoria']) && $_GET['idcategoria'] !== ''
            ? (int) $_GET['idcategoria']
            : null;
        $activo = isset($_GET['activo']) && $_GET['activo'] !== ''
            ? (int) $_GET['activo']
            : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = min(100, max(1, (int) ($_GET['limite'] ?? 10)));

        $dao = new CatalogoDAO();
        $resultado = $dao->listarProductos($q, $idCategoria, $activo, $page, $limite);
        Respuesta::ok($resultado);
    }

    public function crearProducto(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $modelo = new Producto($entrada);

        $error = $modelo->validar();
        if ($error !== null) {
            Respuesta::error($error, 422);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarCategoriaPorId($modelo->idcategoria)) {
            Respuesta::error('La categoría seleccionada no existe', 422);
        }

        if ($modelo->idproveedor !== null) {
            $prov = $dao->buscarProveedorPorId($modelo->idproveedor);
            if (!$prov || (int) $prov['activo'] !== 1) {
                Respuesta::error('El proveedor seleccionado no existe o está inactivo', 422);
            }
        }

        try {
            $id = $dao->crearProducto($modelo);
            Respuesta::ok(['idproducto' => $id], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe un producto con ese código de barras', 409);
            }
            throw $e;
        }
    }

    public function actualizarProducto(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de producto inválido', 400);
        }

        $dao = new CatalogoDAO();
        $existente = $dao->buscarProductoPorId($id);
        if (!$existente) {
            Respuesta::error('Producto no encontrado', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $entrada['idproducto'] = $id;
        $modelo = new Producto($entrada);

        $error = $modelo->validar();
        if ($error !== null) {
            Respuesta::error($error, 422);
        }

        if (!$dao->buscarCategoriaPorId($modelo->idcategoria)) {
            Respuesta::error('La categoría seleccionada no existe', 422);
        }

        if ($modelo->idproveedor !== null) {
            $prov = $dao->buscarProveedorPorId($modelo->idproveedor);
            if (!$prov) {
                Respuesta::error('El proveedor seleccionado no existe', 422);
            }
            if ((int) $prov['activo'] !== 1 && (int) $existente['idproveedor'] !== $modelo->idproveedor) {
                Respuesta::error('No puedes asignar un proveedor inactivo', 422);
            }
        }

        try {
            $dao->actualizarProducto($modelo);
            Respuesta::ok(['mensaje' => 'Producto actualizado']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Otro producto ya tiene ese código de barras', 409);
            }
            throw $e;
        }
    }

    public function eliminarProducto(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de producto inválido', 400);
        }

        $dao = new CatalogoDAO();
        if (!$dao->buscarProductoPorId($id)) {
            Respuesta::error('Producto no encontrado', 404);
        }

        if ($dao->contarMovimientosProducto($id) > 0 || $dao->sumarExistenciasProducto($id) > 0) {
            $dao->desactivarProducto($id);
            Respuesta::ok(['mensaje' => 'El producto tiene movimientos registrados y fue dado de baja (inactivo)']);
        }

        $dao->eliminarProducto($id);
        Respuesta::ok(['mensaje' => 'Producto eliminado']);
    }

    public function existenciasProducto(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Respuesta::error('Identificador de producto inválido', 400);
        }

        $dao = new CatalogoDAO();
        $producto = $dao->buscarProductoPorId($id);
        if (!$producto) {
            Respuesta::error('Producto no encontrado', 404);
        }

        $existencias = $dao->obtenerExistenciasProducto($id);
        Respuesta::ok([
            'producto' => [
                'idproducto' => (int) $producto['idproducto'],
                'nombre' => $producto['nombre'],
                'unidadmedida' => $producto['unidadmedida'],
                'stockminimo' => (float) $producto['stockminimo'],
                'stockmaximo' => (float) $producto['stockmaximo'],
            ],
            'existencias' => $existencias,
        ]);
    }
}