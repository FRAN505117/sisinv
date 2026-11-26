<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\UsuarioDAO;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use App\Models\Usuario;
use PDOException;

class UsuariosController
{
    public function listarUsuarios(): void
    {
        $dao = new UsuarioDAO();
        Respuesta::ok($dao->listarUsuarios());
    }

    public function crearUsuario(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $modelo = new Usuario($entrada);

        $errorValidacion = $modelo->validar();
        if ($errorValidacion !== null) {
            Respuesta::error($errorValidacion, 422);
        }

        $contrasena = (string) ($entrada['contrasena'] ?? '');
        $errorClave = Usuario::validarContrasena($contrasena);
        if ($errorClave !== null) {
            Respuesta::error($errorClave, 422);
        }

        $dao = new UsuarioDAO();
        if (!$dao->buscarRolPorId($modelo->idrol)) {
            Respuesta::error('El rol seleccionado no existe', 422);
        }

        try {
            $hash = password_hash($contrasena, PASSWORD_DEFAULT);
            $id = $dao->crearUsuario($modelo, $hash);
            Respuesta::ok(['idusuario' => $id], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('El nombre de usuario o correo ya está registrado', 409);
            }
            throw $e;
        }
    }

    public function actualizarUsuario(array $params): void
    {
        $idUsuario = (int) ($params['id'] ?? 0);
        if ($idUsuario <= 0) {
            Respuesta::error('Identificador de usuario inválido', 400);
        }

        $dao = new UsuarioDAO();
        $existente = $dao->buscarPorId($idUsuario);
        if (!$existente) {
            Respuesta::error('Usuario no encontrado', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $entrada['idusuario'] = $idUsuario;
        $modelo = new Usuario($entrada);

        $errorValidacion = $modelo->validar();
        if ($errorValidacion !== null) {
            Respuesta::error($errorValidacion, 422);
        }

        $rolNuevo = $dao->buscarRolPorId($modelo->idrol);
        if (!$rolNuevo) {
            Respuesta::error('El rol seleccionado no existe', 422);
        }

        $actual = Sesion::usuarioActual();
        $esMismoUsuario = $actual && ((int) $actual['idusuario'] === $idUsuario);
        $eraAdminActivo = ((int) $existente['activo'] === 1) && ($existente['rol'] === 'Administrador');
        $seguiraAdminActivo = ($modelo->activo === 1) && ($rolNuevo['nombre'] === 'Administrador');

        if ($esMismoUsuario && !$seguiraAdminActivo) {
            Respuesta::error('No puedes desactivarte ni quitarte el rol de Administrador a ti mismo', 409);
        }

        if ($eraAdminActivo && !$seguiraAdminActivo && $dao->contarAdministradoresActivos() <= 1) {
            Respuesta::error('No se puede desactivar ni cambiar el rol del último administrador activo', 409);
        }

        $hashNuevo = null;
        $claveNueva = (string) ($entrada['contrasena'] ?? '');
        if ($claveNueva !== '') {
            $errorClave = Usuario::validarContrasena($claveNueva);
            if ($errorClave !== null) {
                Respuesta::error($errorClave, 422);
            }
            $hashNuevo = password_hash($claveNueva, PASSWORD_DEFAULT);
        }

        try {
            $dao->actualizarUsuario($modelo, $hashNuevo);
            Respuesta::ok(['mensaje' => 'Usuario actualizado']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('El nombre de usuario o correo ya pertenece a otro usuario', 409);
            }
            throw $e;
        }
    }

    public function eliminarUsuario(array $params): void
    {
        $idUsuario = (int) ($params['id'] ?? 0);
        if ($idUsuario <= 0) {
            Respuesta::error('Identificador de usuario inválido', 400);
        }

        $dao = new UsuarioDAO();
        $existente = $dao->buscarPorId($idUsuario);
        if (!$existente) {
            Respuesta::error('Usuario no encontrado', 404);
        }

        $actual = Sesion::usuarioActual();
        if ($actual && ((int) $actual['idusuario'] === $idUsuario)) {
            Respuesta::error('No puedes eliminar ni desactivar tu propia cuenta', 409);
        }

        $esAdminActivo = ((int) $existente['activo'] === 1) && ($existente['rol'] === 'Administrador');
        if ($esAdminActivo && $dao->contarAdministradoresActivos() <= 1) {
            Respuesta::error('No se puede eliminar al último administrador activo', 409);
        }

        if ($dao->contarMovimientosUsuario($idUsuario) > 0) {
            $dao->desactivarUsuario($idUsuario);
            Respuesta::ok(['mensaje' => 'El usuario tiene movimientos históricos y fue dado de baja (inactivo)']);
        }

        $dao->eliminarUsuario($idUsuario);
        Respuesta::ok(['mensaje' => 'Usuario eliminado']);
    }

    public function listarRoles(): void
    {
        $dao = new UsuarioDAO();
        Respuesta::ok($dao->listarRoles());
    }

    public function crearRol(): void
    {
        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));

        if ($nombre === '' || mb_strlen($nombre) < 3) {
            Respuesta::error('El nombre del rol debe tener al menos 3 caracteres', 422);
        }

        $dao = new UsuarioDAO();
        try {
            $id = $dao->crearRol($nombre, $descripcion !== '' ? $descripcion : null);
            Respuesta::ok(['idrol' => $id], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe un rol con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function actualizarRol(array $params): void
    {
        $idRol = (int) ($params['id'] ?? 0);
        if ($idRol <= 0) {
            Respuesta::error('Identificador de rol inválido', 400);
        }

        $dao = new UsuarioDAO();
        $existente = $dao->buscarRolPorId($idRol);
        if (!$existente) {
            Respuesta::error('Rol no encontrado', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));

        if ($nombre === '' || mb_strlen($nombre) < 3) {
            Respuesta::error('El nombre del rol debe tener al menos 3 caracteres', 422);
        }

        if ($existente['nombre'] === 'Administrador' && $nombre !== 'Administrador') {
            Respuesta::error('El rol base Administrador no puede cambiar de nombre', 409);
        }

        try {
            $dao->actualizarRol($idRol, $nombre, $descripcion !== '' ? $descripcion : null);
            Respuesta::ok(['mensaje' => 'Rol actualizado']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Respuesta::error('Ya existe otro rol con ese nombre', 409);
            }
            throw $e;
        }
    }

    public function eliminarRol(array $params): void
    {
        $idRol = (int) ($params['id'] ?? 0);
        if ($idRol <= 0) {
            Respuesta::error('Identificador de rol inválido', 400);
        }

        $dao = new UsuarioDAO();
        $existente = $dao->buscarRolPorId($idRol);
        if (!$existente) {
            Respuesta::error('Rol no encontrado', 404);
        }

        if ($existente['nombre'] === 'Administrador') {
            Respuesta::error('No se puede eliminar el rol Administrador', 409);
        }

        if ($dao->contarUsuariosEnRol($idRol) > 0) {
            Respuesta::error('No se puede eliminar el rol porque tiene usuarios asignados', 409);
        }

        $dao->eliminarRol($idRol);
        Respuesta::ok(['mensaje' => 'Rol eliminado']);
    }

    public function listarPermisos(): void
    {
        $dao = new UsuarioDAO();
        Respuesta::ok($dao->listarPermisos());
    }

    public function guardarPermisosRol(array $params): void
    {
        $idRol = (int) ($params['id'] ?? 0);
        if ($idRol <= 0) {
            Respuesta::error('Identificador de rol inválido', 400);
        }

        $dao = new UsuarioDAO();
        $rol = $dao->buscarRolPorId($idRol);
        if (!$rol) {
            Respuesta::error('Rol no encontrado', 404);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $idsPermisos = $entrada['permisos'] ?? [];
        if (!is_array($idsPermisos)) {
            Respuesta::error('La lista de permisos debe ser un arreglo', 422);
        }

        if ($rol['nombre'] === 'Administrador') {
            $catalogo = $dao->listarPermisos();
            $idAdminPerm = null;
            foreach ($catalogo as $perm) {
                if ($perm['clave'] === 'usuarios.admin') {
                    $idAdminPerm = (int) $perm['idpermiso'];
                    break;
                }
            }
            if ($idAdminPerm !== null && !in_array($idAdminPerm, array_map('intval', $idsPermisos), true)) {
                Respuesta::error('El rol Administrador debe conservar el permiso usuarios.admin', 409);
            }
        }

        $dao->guardarPermisosRol($idRol, $idsPermisos);
        Respuesta::ok(['mensaje' => 'Permisos del rol actualizados']);
    }
}