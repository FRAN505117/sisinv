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
            $this->errorEntrada ??= 'El nombre del producto debe ser texto UTF-8 de 3 a 200 caracteres';
        } elseif (!Entrada::nombreValido($nombre, 3, 200)) {
            $this->errorEntrada ??= 'El nombre del producto debe tener de 3 a 200 caracteres, incluir letras y no repetir letras cuatro veces seguidas';
        }

        $this->codigobarras = $this->textoOpcional($datos, 'codigobarras', 100, 'El código de barras');
        if ($this->codigobarras !== null && !preg_match('/^[A-Za-z0-9\-_]{3,100}$/D', $this->codigobarras)) {
            $this->errorEntrada ??= 'El código debe contener de 3 a 100 caracteres: letras, números, guion o guion bajo';
        }
        $this->unidadmedida = $this->textoOpcional($datos, 'unidadmedida', 30, 'La unidad de medida');

        $this->costo = $this->decimalRequerido($datos, 'costo', 2, 'El costo');
        $this->precio = $this->decimalRequerido($datos, 'precio', 2, 'El precio');
        $this->stockminimo = $this->decimalRequerido($datos, 'stockminimo', 3, 'El stock mínimo');
        $this->stockmaximo = $this->decimalRequerido($datos, 'stockmaximo', 3, 'El stock máximo');

        if ((float) $this->costo <= 0) {
            $this->errorEntrada ??= 'El costo debe ser mayor que cero';
        }
        if ((float) $this->precio <= 0) {
            $this->errorEntrada ??= 'El precio debe ser mayor que cero';
        }
        $unidad = mb_strtolower(trim((string) $this->unidadmedida), 'UTF-8');
        $unidadPermiteDecimal = in_array($unidad, ['kg', 'litro', 'metro', 'gramo'], true);
        if (!$unidadPermiteDecimal) {
            foreach (['stock mínimo' => $this->stockminimo, 'stock máximo' => $this->stockmaximo] as $etiqueta => $stock) {
                [, $fraccion] = explode('.', $stock);
                if ($fraccion !== '000') {
                    $this->errorEntrada ??= "El {$etiqueta} debe ser un entero para la unidad seleccionada";
                }
            }
        }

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
        if ((float) $this->stockmaximo < (float) $this->stockminimo) {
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
