<?php

declare(strict_types=1);

namespace App\Models;

class Producto
{
    public ?int $idproducto;
    public int $idcategoria;
    public ?int $idproveedor;
    public string $nombre;
    public ?string $codigobarras;
    public ?string $unidadmedida;
    public float $costo;
    public float $ganancia;
    public float $precio;
    public float $stockminimo;
    public float $stockmaximo;
    public int $activo;

    public function __construct(array $datos = [])
    {
        $this->idproducto = isset($datos['idproducto']) && $datos['idproducto'] !== ''
            ? (int) $datos['idproducto']
            : null;
        $this->idcategoria = (int) ($datos['idcategoria'] ?? 0);

        $prov = $datos['idproveedor'] ?? null;
        $this->idproveedor = ($prov !== null && $prov !== '' && (int) $prov > 0)
            ? (int) $prov
            : null;

        $this->nombre = trim((string) ($datos['nombre'] ?? ''));

        $codigo = trim((string) ($datos['codigobarras'] ?? ''));
        $this->codigobarras = $codigo !== '' ? $codigo : null;

        $unidad = trim((string) ($datos['unidadmedida'] ?? ''));
        $this->unidadmedida = $unidad !== '' ? $unidad : null;

        $this->costo = round((float) ($datos['costo'] ?? 0), 2);
        $this->precio = round((float) ($datos['precio'] ?? 0), 2);
        $this->ganancia = round($this->precio - $this->costo, 2);
        $this->stockminimo = round((float) ($datos['stockminimo'] ?? 0), 3);
        $this->stockmaximo = round((float) ($datos['stockmaximo'] ?? 0), 3);
        $this->activo = isset($datos['activo']) ? (int) $datos['activo'] : 1;
    }

    public function validar(): ?string
    {
        if ($this->nombre === '' || mb_strlen($this->nombre) < 2) {
            return 'El nombre del producto debe tener al menos 2 caracteres';
        }
        if ($this->idcategoria <= 0) {
            return 'Debes seleccionar una categoría válida';
        }
        if ($this->costo < 0 || $this->precio < 0) {
            return 'El costo y el precio no pueden ser negativos';
        }
        if ($this->stockminimo < 0 || $this->stockmaximo < 0) {
            return 'Los niveles de stock mínimo y máximo no pueden ser negativos';
        }
        if ($this->stockmaximo > 0 && $this->stockmaximo < $this->stockminimo) {
            return 'El stock máximo no puede ser menor al stock mínimo';
        }
        return null;
    }
}