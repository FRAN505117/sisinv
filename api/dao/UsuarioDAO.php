<?php

declare(strict_types=1);

namespace App\Dao;

use App\Core\Db;
use PDO;

class UsuarioDAO
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Db::conectar();
    }

    public function buscarPorCredencial(string $credencial): ?array
    {
        $sql = 'SELECT u.idusuario, u.nombre, u.usuario, u.correo, u.contrasena,
                       u.idrol, u.activo, r.nombre AS rol
                FROM usuarios u
                INNER JOIN roles r ON r.idrol = u.idrol
                WHERE u.usuario = :usuario OR u.correo = :correo
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':usuario' => $credencial,
            ':correo' => $credencial,
        ]);

        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function buscarPorIdConPermisos(int $idUsuario): ?array
    {
        $sql = 'SELECT u.idusuario, u.nombre, u.usuario, u.correo,
                       u.idrol, u.activo, r.nombre AS rol
                FROM usuarios u
                INNER JOIN roles r ON r.idrol = u.idrol
                WHERE u.idusuario = :idusuario
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':idusuario' => $idUsuario]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            return null;
        }

        $usuario['idusuario'] = (int) $usuario['idusuario'];
        $usuario['idrol'] = (int) $usuario['idrol'];
        $usuario['activo'] = (int) $usuario['activo'];
        $usuario['permisos'] = $this->obtenerPermisosPorRol($usuario['idrol']);

        return $usuario;
    }

    public function obtenerPermisosPorRol(int $idRol): array
    {
        $sql = 'SELECT p.clave
                FROM rolpermiso rp
                INNER JOIN permisos p ON p.idpermiso = rp.idpermiso
                WHERE rp.idrol = :idrol
                ORDER BY p.clave';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':idrol' => $idRol]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}