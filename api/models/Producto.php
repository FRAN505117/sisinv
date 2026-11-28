<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\Entrada;

class Producto
{
    public ?int $idproducto;
    public int $idcategoria;
    public ?int $idproveedor;
    public string $nombre;
    public ?string $codigobarras;
    public ?string $unidadmedida;
    public string $costo;
    public string $ganancia;
    public string $precio;
    public string $stockminimo;
    public string $stockmaximo;
    public int $activo;

    private ?string $errorEntrada = null;

    public function __construct(array $datos = [])
    {
        $this->idproducto = isset($datos['idproducto'])
            ? Entrada::enteroPositivo($datos['idproducto'])
            : null;
        $this->idcategoria = Entrada::enteroPositivo($datos['idcategoria'] ?? null) ?? 0;
        if ($this->idcategoria === 0) {
            $this->errorEntrada = 'Debes seleccionar una categoría válida';
        }

        $proveedor = $datos['idproveedor'] ?? null;
        $this->idproveedor = ($proveedor === null || $proveedor === '')
            ? null
            : Entrada::enteroPositivo($proveedor);
        if ($proveedor !== null && $proveedor !== '' && $this->idproveedor === null) {
            $this->errorEntrada ??= 'El proveedor seleccionado debe ser un identificador entero positivo';
        }

        $nombre = Entrada::texto($datos['nombre'] ?? null, 200);
        $this->nombre = $nombre ?? '';
        if ($nombre === null) {
            $this->errorEntrada ??= 'El nombre del producto debe ser texto UTF-8 de hasta 200 caracteres';
        }

        $this->codigobarras = $this->textoOpcional($datos, 'codigobarras', 100, 'El código de barras');
        $this->unidadmedida = $this->textoOpcional($datos, 'unidadmedida', 30, 'La unidad de medida');

        $this->costo = $this->decimalRequerido($datos, 'costo', 2, 'El costo');
        $this->precio = $this->decimalRequerido($datos, 'precio', 2, 'El precio');
        $this->stockminimo = $this->decimalRequerido($datos, 'stockminimo', 3, 'El stock mínimo');
        $this->stockmaximo = $this->decimalRequerido($datos, 'stockmaximo', 3, 'El stock máximo');

        $activo = array_key_exists('activo', $datos) ? $datos['activo'] : 1;
        $this->activo = in_array($activo, [0, 1, '0', '1'], true) ? (int) $activo : -1;
        if ($this->activo === -1) {
            $this->errorEntrada ??= 'El estado activo debe ser 0 o 1';
        }

        $this->ganancia = $this->calcularGanancia($this->precio, $this->costo);
    }

    public function validar(): ?string
    {
        if ($this->errorEntrada !== null) {
            return $this->errorEntrada;
        }
        if (mb_strlen($this->nombre, 'UTF-8') < 2) {
            return 'El nombre del producto debe tener al menos 2 caracteres';
        }
        if ($this->activo === 1 && (float) $this->precio <= 0) {
            return 'El precio de venta debe ser mayor que cero para productos activos';
        }
        if ((float) $this->stockmaximo > 0 && (float) $this->stockmaximo < (float) $this->stockminimo) {
            return 'El stock máximo no puede ser menor al stock mínimo';
        }
        return null;
    }

    private function textoOpcional(array $datos, string $campo, int $maximo, string $etiqueta): ?string
    {
        $valor = $datos[$campo] ?? null;
        if ($valor === null || $valor === '') {
            return null;
        }

        $texto = Entrada::texto($valor, $maximo);
        if ($texto === null || $texto === '') {
            $this->errorEntrada ??= "{$etiqueta} debe ser texto UTF-8 de hasta {$maximo} caracteres";
            return null;
        }
        return $texto;
    }

    private function decimalRequerido(array $datos, string $campo, int $escala, string $etiqueta): string
    {
        $valor = $datos[$campo] ?? null;
        $decimal = Entrada::decimal($valor, $escala);
        if ($decimal === null) {
            $this->errorEntrada ??= "{$etiqueta} debe ser un decimal válido con hasta {$escala} decimales dentro del rango permitido";
            return '0.' . str_repeat('0', $escala);
        }
        return $decimal;
    }

    private function calcularGanancia(string $precio, string $costo): string
    {
        $a = $this->aCentavos($precio);
        $b = $this->aCentavos($costo);
        $centavos = $a - $b;
        $signo = $centavos < 0 ? '-' : '';
        $centavos = abs($centavos);
        return $signo . intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function aCentavos(string $valor): int
    {
        [$entero, $fraccion] = explode('.', $valor);
        return ((int) $entero * 100) + (int) $fraccion;
    }
}
