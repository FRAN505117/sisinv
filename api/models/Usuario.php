<?php

declare(strict_types=1);

namespace App\Models;

class Usuario
{
    public ?int $idusuario;
    public string $nombre;
    public string $usuario;
    public string $correo;
    public int $idrol;
    public int $activo;

    public function __construct(array $datos = [])
    {
        $this->idusuario = isset($datos['idusuario']) ? (int) $datos['idusuario'] : null;
        $this->nombre = trim((string) ($datos['nombre'] ?? ''));
        $this->usuario = trim((string) ($datos['usuario'] ?? ''));
        $this->correo = trim((string) ($datos['correo'] ?? ''));
        $this->idrol = (int) ($datos['idrol'] ?? 0);
        $this->activo = isset($datos['activo']) ? (int) $datos['activo'] : 1;
    }

    public function validar(): ?string
    {
        if ($this->nombre === '' || mb_strlen($this->nombre) < 3) {
            return 'El nombre debe tener al menos 3 caracteres';
        }
        if ($this->usuario === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $this->usuario)) {
            return 'El usuario debe tener entre 3 y 50 caracteres alfanuméricos';
        }
        if (!filter_var($this->correo, FILTER_VALIDATE_EMAIL)) {
            return 'El correo electrónico no es válido';
        }
        if ($this->idrol <= 0) {
            return 'Debes seleccionar un rol válido';
        }
        return null;
    }

    public static function validarContrasena(string $clave): ?string
    {
        if (strlen($clave) < 8) {
            return 'La contraseña debe tener al menos 8 caracteres';
        }
        if (!preg_match('/[A-Za-z]/', $clave) || !preg_match('/[0-9]/', $clave)) {
            return 'La contraseña debe incluir al menos una letra y un número';
        }
        return null;
    }
}