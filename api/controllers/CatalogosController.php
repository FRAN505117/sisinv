<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\CatalogoDAO;
use App\Helpers\Entrada;
use App\Helpers\Respuesta;
use App\Models\Producto;
use DomainException;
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
        $entrada = Entrada::json();
        $nombre = $this->textoRequerido($entrada, 'nombre', 'El nombre de la categoría', 100);
        $descripcion = $this->textoOpcional($entrada, 'descripcion', 'La descripción', 255);

        $dao = new CatalogoDAO();
        try {
            $id = $dao->crearCategoria($nombre, $descripcion);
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
        $id = $this->idRuta($params, 'categoría');

        $dao = new CatalogoDAO();
        if (!$dao->buscarCategoriaPorId($id)) {
            Respuesta::error('Categoría no encontrada', 404);
        }

        $entrada = Entrada::json();
        $nombre = $this->textoRequerido($entrada, 'nombre', 'El nombre de la categoría', 100);
        $descripcion = $this->textoOpcional($entrada, 'descripcion', 'La descripción', 255);

        try {
            $dao->actualizarCategoria($id, $nombre, $descripcion);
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
        $id = $this->idRuta($params, 'categoría');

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
        $entrada = Entrada::json();
        $nombre = $this->textoRequerido($entrada, 'nombre', 'El nombre del almacén', 100);
        $ubicacion = $this->textoOpcional($entrada, 'ubicacion', 'La ubicación', 255);
        $activo = $this->activo($entrada);

        $dao = new CatalogoDAO();
        try {
            $id = $dao->crearAlmacen($nombre, $ubicacion, $activo);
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
        $id = $this->idRuta($params, 'almacén');

        $dao = new CatalogoDAO();
        $existente = $dao->buscarAlmacenPorId($id);
        if (!$existente) {
            Respuesta::error('Almacén no encontrado', 404);
        }

        $entrada = Entrada::json();
        $nombre = $this->textoRequerido($entrada, 'nombre', 'El nombre del almacén', 100);
        $ubicacion = $this->textoOpcional($entrada, 'ubicacion', 'La ubicación', 255);
        $activo = $this->activo($entrada);

        if ($activo === 0 && $dao->sumarExistenciasAlmacen($id) > 0) {
            Respuesta::error('No se puede desactivar el almacén porque tiene existencias mayores a cero', 409);
        }

        try {
            $dao->actualizarAlmacen($id, $nombre, $ubicacion, $activo);
            Respuesta::ok(['mensaje' => 'Almacén actualizado']);
        } catch (DomainException $e) {
            Respuesta::error($e->getMessage(), 409);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe otro almacén con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function eliminarAlmacen(array $params): void
    {
        $id = $this->idRuta($params, 'almacén');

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
        $entrada = Entrada::json();
        $nombre = $this->textoRequerido($entrada, 'nombre', 'El nombre del proveedor', 150);
        $telefono = $this->telefonoOpcional($entrada);
        $direccion = $this->textoOpcional($entrada, 'direccion', 'La dirección', 255);
        $activo = $this->activo($entrada);

        $dao = new CatalogoDAO();
        if ($dao->existeProveedorPorNombre($nombre)) {
            Respuesta::error('Ya existe un proveedor con ese nombre', 409);
        }
        try {
            $id = $dao->crearProveedor($nombre, $telefono, $direccion, $activo);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe un proveedor con ese nombre', 409);
            }
            throw $e;
        }
        Respuesta::ok(['idproveedor' => $id], 201);
    }

    public function actualizarProveedor(array $params): void
    {
        $id = $this->idRuta($params, 'proveedor');

        $dao = new CatalogoDAO();
        if (!$dao->buscarProveedorPorId($id)) {
            Respuesta::error('Proveedor no encontrado', 404);
        }

        $entrada = Entrada::json();
        $nombre = $this->textoRequerido($entrada, 'nombre', 'El nombre del proveedor', 150);
        $telefono = $this->telefonoOpcional($entrada);
        $direccion = $this->textoOpcional($entrada, 'direccion', 'La dirección', 255);
        $activo = $this->activo($entrada);

        if ($dao->existeProveedorPorNombre($nombre, $id)) {
            Respuesta::error('Ya existe un proveedor con ese nombre', 409);
        }
        try {
            $dao->actualizarProveedor($id, $nombre, $telefono, $direccion, $activo);
            Respuesta::ok(['mensaje' => 'Proveedor actualizado']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe un proveedor con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function eliminarProveedor(array $params): void
    {
        $id = $this->idRuta($params, 'proveedor');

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
        $q = Entrada::texto($_GET['q'] ?? '', 200);
        if ($q === null) {
            Respuesta::error('El parámetro q debe ser texto UTF-8 de hasta 200 caracteres', 422);
        }
        $idCategoria = $this->enteroQueryOpcional('idcategoria');
        $activo = null;
        if (isset($_GET['activo']) && $_GET['activo'] !== '') {
            if (!in_array($_GET['activo'], ['0', '1', 0, 1], true)) {
                Respuesta::error('El filtro activo debe ser 0 o 1', 422);
            }
            $activo = (int) $_GET['activo'];
        }
        $page = $this->enteroQuery('page', 1, PHP_INT_MAX);
        $limite = $this->enteroQuery('limite', 10, 100);

        $dao = new CatalogoDAO();
        $resultado = $dao->listarProductos($q, $idCategoria, $activo, $page, $limite);
        Respuesta::ok($resultado);
    }

    public function crearProducto(): void
    {
        $entrada = Entrada::json();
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
        $id = $this->idRuta($params, 'producto');

        $dao = new CatalogoDAO();
        $existente = $dao->buscarProductoPorId($id);
        if (!$existente) {
            Respuesta::error('Producto no encontrado', 404);
        }

        $entrada = Entrada::json();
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
        $id = $this->idRuta($params, 'producto');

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
        $id = $this->idRuta($params, 'producto');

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
                'stockminimo' => (string) $producto['stockminimo'],
                'stockmaximo' => (string) $producto['stockmaximo'],
            ],
            'existencias' => $existencias,
        ]);
    }

    private function idRuta(array $params, string $recurso): int
    {
        $id = Entrada::enteroPositivo($params['id'] ?? null);
        if ($id === null) {
            Respuesta::error("Identificador de {$recurso} inválido", 400);
        }
        return $id;
    }

    private function textoRequerido(array $entrada, string $campo, string $etiqueta, int $maximo): string
    {
        $valor = $entrada[$campo] ?? null;
        $texto = Entrada::texto($valor, $maximo);
        if ($texto === null || !Entrada::nombreValido($texto, 3, $maximo)) {
            Respuesta::error("{$etiqueta} debe tener entre 3 y {$maximo} caracteres, incluir letras y no repetir letras cuatro veces seguidas", 422);
        }
        return $texto;
    }

    private function telefonoOpcional(array $entrada): ?string
    {
        $telefono = $this->textoOpcional($entrada, 'telefono', 'El teléfono', 30);
        if ($telefono !== null && !preg_match('/^[0-9+\-\s()]{7,30}$/D', $telefono)) {
            Respuesta::error('El teléfono debe tener de 7 a 30 caracteres y contener solo números, +, -, espacios o paréntesis', 422);
        }
        return $telefono;
    }

    private function textoOpcional(array $entrada, string $campo, string $etiqueta, int $maximo): ?string
    {
        $valor = $entrada[$campo] ?? null;
        if ($valor === null || $valor === '') {
            return null;
        }
        $texto = Entrada::texto($valor, $maximo);
        if ($texto === null) {
            Respuesta::error("{$etiqueta} debe ser texto UTF-8 de hasta {$maximo} caracteres", 422);
        }
        return $texto === '' ? null : $texto;
    }

    private function activo(array $entrada): int
    {
        $valor = array_key_exists('activo', $entrada) ? $entrada['activo'] : 1;
        if (!in_array($valor, [0, 1, '0', '1'], true)) {
            Respuesta::error('El estado activo debe ser 0 o 1', 422);
        }
        return (int) $valor;
    }

    private function enteroQueryOpcional(string $campo): ?int
    {
        if (!isset($_GET[$campo]) || $_GET[$campo] === '') {
            return null;
        }
        $valor = Entrada::enteroPositivo($_GET[$campo]);
        if ($valor === null) {
            Respuesta::error("El filtro {$campo} debe ser un entero positivo", 422);
        }
        return $valor;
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