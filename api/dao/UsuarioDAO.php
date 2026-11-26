<?php

declare(strict_types=1);

namespace App\Dao;

use App\Core\Db;
use App\Models\Usuario;
use PDO;
use Throwable;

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

    public function buscarPorCorreoActivo(string $correo): ?array
    {
        $sql = 'SELECT idusuario, nombre, usuario, correo, idrol, activo
                FROM usuarios
                WHERE correo = :correo AND activo = 1
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':correo' => $correo]);
        $fila = $stmt->fetch();

        return $fila ?: null;
    }

    public function buscarPorId(int $idUsuario): ?array
    {
        $sql = 'SELECT u.idusuario, u.nombre, u.usuario, u.correo, u.contrasena,
                       u.idrol, u.activo, u.creadoen, r.nombre AS rol
                FROM usuarios u
                INNER JOIN roles r ON r.idrol = u.idrol
                WHERE u.idusuario = :idusuario
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':idusuario' => $idUsuario]);
        $fila = $stmt->fetch();

        return $fila ?: null;
    }

    public function buscarPorIdConPermisos(int $idUsuario): ?array
    {
        $usuario = $this->buscarPorId($idUsuario);
        if (!$usuario) {
            return null;
        }

        unset($usuario['contrasena']);
        $usuario['idusuario'] = (int) $usuario['idusuario'];
        $usuario['idrol'] = (int) $usuario['idrol'];
        $usuario['activo'] = (int) $usuario['activo'];
        $usuario['permisos'] = $this->obtenerPermisosPorRol($usuario['idrol']);

        return $usuario;
    }

    public function listarUsuarios(): array
    {
        $sql = 'SELECT u.idusuario, u.nombre, u.usuario, u.correo,
                       u.idrol, u.activo, u.creadoen, r.nombre AS rol
                FROM usuarios u
                INNER JOIN roles r ON r.idrol = u.idrol
                ORDER BY u.idusuario ASC';

        $filas = $this->pdo->query($sql)->fetchAll();
        foreach ($filas as &$fila) {
            $fila['idusuario'] = (int) $fila['idusuario'];
            $fila['idrol'] = (int) $fila['idrol'];
            $fila['activo'] = (int) $fila['activo'];
        }

        return $filas;
    }

    public function crearUsuario(Usuario $u, string $hashContrasena): int
    {
        $sql = 'INSERT INTO usuarios (nombre, usuario, correo, contrasena, idrol, activo)
                VALUES (:nombre, :usuario, :correo, :contrasena, :idrol, :activo)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nombre' => $u->nombre,
            ':usuario' => $u->usuario,
            ':correo' => $u->correo,
            ':contrasena' => $hashContrasena,
            ':idrol' => $u->idrol,
            ':activo' => $u->activo,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarUsuario(Usuario $u, ?string $hashContrasena = null): void
    {
        if ($hashContrasena !== null) {
            $sql = 'UPDATE usuarios
                    SET nombre = :nombre, usuario = :usuario, correo = :correo,
                        contrasena = :contrasena, idrol = :idrol, activo = :activo
                    WHERE idusuario = :idusuario';
            $params = [
                ':nombre' => $u->nombre,
                ':usuario' => $u->usuario,
                ':correo' => $u->correo,
                ':contrasena' => $hashContrasena,
                ':idrol' => $u->idrol,
                ':activo' => $u->activo,
                ':idusuario' => $u->idusuario,
            ];
        } else {
            $sql = 'UPDATE usuarios
                    SET nombre = :nombre, usuario = :usuario, correo = :correo,
                        idrol = :idrol, activo = :activo
                    WHERE idusuario = :idusuario';
            $params = [
                ':nombre' => $u->nombre,
                ':usuario' => $u->usuario,
                ':correo' => $u->correo,
                ':idrol' => $u->idrol,
                ':activo' => $u->activo,
                ':idusuario' => $u->idusuario,
            ];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function actualizarContrasena(int $idUsuario, string $hashContrasena): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET contrasena = :contrasena WHERE idusuario = :idusuario');
        $stmt->execute([
            ':contrasena' => $hashContrasena,
            ':idusuario' => $idUsuario,
        ]);
    }

    public function contarMovimientosUsuario(int $idUsuario): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM movimientos WHERE idusuario = :idusuario');
        $stmt->execute([':idusuario' => $idUsuario]);
        return (int) $stmt->fetchColumn();
    }

    public function desactivarUsuario(int $idUsuario): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET activo = 0 WHERE idusuario = :idusuario');
        $stmt->execute([':idusuario' => $idUsuario]);
    }

    public function eliminarUsuario(int $idUsuario): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM usuarios WHERE idusuario = :idusuario');
        $stmt->execute([':idusuario' => $idUsuario]);
    }

    public function contarAdministradoresActivos(): int
    {
        $sql = "SELECT COUNT(*)
                FROM usuarios u
                INNER JOIN roles r ON r.idrol = u.idrol
                WHERE u.activo = 1 AND r.nombre = 'Administrador'";
        return (int) $this->pdo->query($sql)->fetchColumn();
    }

    public function listarRoles(): array
    {
        $sql = 'SELECT r.idrol, r.nombre, r.descripcion,
                       COUNT(u.idusuario) AS totalusuarios
                FROM roles r
                LEFT JOIN usuarios u ON u.idrol = r.idrol
                GROUP BY r.idrol, r.nombre, r.descripcion
                ORDER BY r.idrol ASC';

        $roles = $this->pdo->query($sql)->fetchAll();
        foreach ($roles as &$rol) {
            $rol['idrol'] = (int) $rol['idrol'];
            $rol['totalusuarios'] = (int) $rol['totalusuarios'];
            $rol['permisos'] = $this->obtenerIdsPermisosPorRol($rol['idrol']);
        }

        return $roles;
    }

    public function buscarRolPorId(int $idRol): ?array
    {
        $stmt = $this->pdo->prepare('SELECT idrol, nombre, descripcion FROM roles WHERE idrol = :idrol LIMIT 1');
        $stmt->execute([':idrol' => $idRol]);
        $rol = $stmt->fetch();
        return $rol ?: null;
    }

    public function crearRol(string $nombre, ?string $descripcion): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO roles (nombre, descripcion) VALUES (:nombre, :descripcion)');
        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarRol(int $idRol, string $nombre, ?string $descripcion): void
    {
        $stmt = $this->pdo->prepare('UPDATE roles SET nombre = :nombre, descripcion = :descripcion WHERE idrol = :idrol');
        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
            ':idrol' => $idRol,
        ]);
    }

    public function contarUsuariosEnRol(int $idRol): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE idrol = :idrol');
        $stmt->execute([':idrol' => $idRol]);
        return (int) $stmt->fetchColumn();
    }

    public function eliminarRol(int $idRol): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM roles WHERE idrol = :idrol');
        $stmt->execute([':idrol' => $idRol]);
    }

    public function listarPermisos(): array
    {
        $sql = 'SELECT idpermiso, clave, descripcion FROM permisos ORDER BY idpermiso ASC';
        $filas = $this->pdo->query($sql)->fetchAll();
        foreach ($filas as &$fila) {
            $fila['idpermiso'] = (int) $fila['idpermiso'];
        }
        return $filas;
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

    public function obtenerIdsPermisosPorRol(int $idRol): array
    {
        $stmt = $this->pdo->prepare('SELECT idpermiso FROM rolpermiso WHERE idrol = :idrol ORDER BY idpermiso');
        $stmt->execute([':idrol' => $idRol]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function guardarPermisosRol(int $idRol, array $idsPermisos): void
    {
        $this->pdo->beginTransaction();
        try {
            $del = $this->pdo->prepare('DELETE FROM rolpermiso WHERE idrol = :idrol');
            $del->execute([':idrol' => $idRol]);

            if (count($idsPermisos) > 0) {
                $ins = $this->pdo->prepare('INSERT INTO rolpermiso (idrol, idpermiso) VALUES (:idrol, :idpermiso)');
                foreach (array_unique(array_map('intval', $idsPermisos)) as $idPermiso) {
                    if ($idPermiso > 0) {
                        $ins->execute([
                            ':idrol' => $idRol,
                            ':idpermiso' => $idPermiso,
                        ]);
                    }
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function crearTokenReset(int $idUsuario, string $tokenHash): void
    {
        $inv = $this->pdo->prepare('UPDATE passwordresets SET usado = 1 WHERE idusuario = :idusuario AND usado = 0');
        $inv->execute([':idusuario' => $idUsuario]);

        $sql = 'INSERT INTO passwordresets (idusuario, tokenhash, expiraen, usado)
                VALUES (:idusuario, :tokenhash, DATE_ADD(NOW(), INTERVAL 30 MINUTE), 0)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':idusuario' => $idUsuario,
            ':tokenhash' => $tokenHash,
        ]);
    }

    public function consumirTokenReset(string $tokenHash, string $nuevaContrasenaHash): bool
    {
        $this->pdo->beginTransaction();
        try {
            $sql = 'SELECT idreset, idusuario
                    FROM passwordresets
                    WHERE tokenhash = :tokenhash AND usado = 0 AND expiraen > NOW()
                    LIMIT 1
                    FOR UPDATE';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':tokenhash' => $tokenHash]);
            $reset = $stmt->fetch();

            if (!$reset) {
                $this->pdo->rollBack();
                return false;
            }

            $updUser = $this->pdo->prepare('UPDATE usuarios SET contrasena = :contrasena WHERE idusuario = :idusuario');
            $updUser->execute([
                ':contrasena' => $nuevaContrasenaHash,
                ':idusuario' => (int) $reset['idusuario'],
            ]);

            $updReset = $this->pdo->prepare('UPDATE passwordresets SET usado = 1 WHERE idreset = :idreset');
            $updReset->execute([':idreset' => (int) $reset['idreset']]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}