<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\Entrada;

class Usuario
{
    public ?int $idusuario;
    public string $nombre;
    public string $usuario;
    public string $correo;
    public int $idrol;
    public int $activo;

    private ?string $errorEntrada = null;

    public function __construct(array $datos = [])
    {
        $this->idusuario = isset($datos['idusuario'])
            ? Entrada::enteroPositivo($datos['idusuario'])
            : null;

        $this->nombre = Entrada::texto($datos['nombre'] ?? null, 120) ?? '';
        if ($this->nombre === '') {
            $this->errorEntrada = 'El nombre debe ser texto UTF-8 de hasta 120 caracteres';
        }

        $this->usuario = Entrada::texto($datos['usuario'] ?? null, 50) ?? '';
        if ($this->usuario === '') {
            $this->errorEntrada ??= 'El usuario debe ser texto de hasta 50 caracteres';
        }

        $this->correo = Entrada::texto($datos['correo'] ?? null, 150) ?? '';
        if ($this->correo === '') {
            $this->errorEntrada ??= 'El correo debe ser texto UTF-8 de hasta 150 caracteres';
        }

        $this->idrol = Entrada::enteroPositivo($datos['idrol'] ?? null) ?? 0;
        if ($this->idrol === 0) {
            $this->errorEntrada ??= 'Debes seleccionar un rol válido';
        }

        $activo = array_key_exists('activo', $datos) ? $datos['activo'] : 1;
        $this->activo = in_array($activo, [0, 1, '0', '1'], true) ? (int) $activo : -1;
        if ($this->activo === -1) {
            $this->errorEntrada ??= 'El estado activo debe ser 0 o 1';
        }
    }

    public function validar(): ?string
    {
        if ($this->errorEntrada !== null) {
            return $this->errorEntrada;
        }
        if (!Entrada::nombreValido($this->nombre, 3, 120, 2)) {
            return 'El nombre debe tener de 3 a 120 caracteres, incluir al menos dos letras y no repetir letras cuatro veces seguidas';
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $this->usuario)) {
            return 'El usuario debe tener entre 3 y 50 caracteres alfanuméricos';
        }
        if (!filter_var($this->correo, FILTER_VALIDATE_EMAIL)) {
            return 'El correo electrónico no es válido';
        }
        return null;
    }

    public static function validarContrasena(string $clave): ?string
    {
        if (mb_strlen($clave, 'UTF-8') < 8) {
            return 'La contraseña debe tener al menos 8 caracteres';
        }
        if (strlen($clave) > 72) {
            return 'La contraseña no debe exceder 72 bytes';
        }
        if (!preg_match('/[A-Z]/', $clave) || !preg_match('/[a-z]/', $clave) || !preg_match('/[0-9]/', $clave)) {
            return 'La contraseña debe incluir al menos una mayúscula, una minúscula y un dígito';
        }
        return null;
    }
}
