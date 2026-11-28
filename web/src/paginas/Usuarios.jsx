import { useCallback, useEffect, useState } from 'react';
import { api } from '../api';
import { useAuth } from '../auth';
import EncabezadoVista from '../componentes/EncabezadoVista';
import Formulario from '../componentes/Formulario';
import Tabla from '../componentes/Tabla';

export default function Usuarios() {
  const { recargarPerfil } = useAuth();
  const [pestana, setPestana] = useState('usuarios');

  const [usuarios, setUsuarios] = useState([]);
  const [roles, setRoles] = useState([]);
  const [permisos, setPermisos] = useState([]);
  const [cargando, setCargando] = useState(true);
  const [errorCarga, setErrorCarga] = useState('');
  const [mensaje, setMensaje] = useState('');

  // Modal Usuario
  const [modalUsuario, setModalUsuario] = useState(false);
  const [formUsuario, setFormUsuario] = useState({
    idusuario: null,
    nombre: '',
    usuario: '',
    correo: '',
    contrasena: '',
    idrol: '',
    activo: 1,
  });
  const [errorUsuario, setErrorUsuario] = useState('');
  const [guardandoUsuario, setGuardandoUsuario] = useState(false);

  // Modal Rol
  const [modalRol, setModalRol] = useState(false);
  const [formRol, setFormRol] = useState({
    idrol: null,
    nombre: '',
    descripcion: '',
  });
  const [errorRol, setErrorRol] = useState('');
  const [guardandoRol, setGuardandoRol] = useState(false);

  // Matriz de permisos editable: { [idrol]: number[] }
  const [matriz, setMatriz] = useState({});
  const [guardandoRolId, setGuardandoRolId] = useState(null);

  const cargarTodo = useCallback(async () => {
    setCargando(true);
    setErrorCarga('');
    try {
      const [listaUsuarios, listaRoles, listaPermisos] = await Promise.all([
        api.get('/usuarios'),
        api.get('/roles'),
        api.get('/permisos'),
      ]);
      setUsuarios(listaUsuarios);
      setRoles(listaRoles);
      setPermisos(listaPermisos);

      const mapa = {};
      for (const r of listaRoles) {
        mapa[r.idrol] = [...(r.permisos || [])];
      }
      setMatriz(mapa);
    } catch (err) {
      setErrorCarga(err.message);
    } finally {
      setCargando(false);
    }
  }, []);

  useEffect(() => {
    cargarTodo();
  }, [cargarTodo]);

  // Acciones Usuarios
  const abrirNuevoUsuario = () => {
    setFormUsuario({
      idusuario: null,
      nombre: '',
      usuario: '',
      correo: '',
      contrasena: '',
      idrol: roles[0]?.idrol || '',
      activo: 1,
    });
    setErrorUsuario('');
    setModalUsuario(true);
  };

  const abrirEditarUsuario = (u) => {
    setFormUsuario({
      idusuario: u.idusuario,
      nombre: u.nombre,
      usuario: u.usuario,
      correo: u.correo,
      contrasena: '',
      idrol: u.idrol,
      activo: u.activo,
    });
    setErrorUsuario('');
    setModalUsuario(true);
  };

  const guardarUsuario = async (e) => {
    e.preventDefault();
    setErrorUsuario('');
    setGuardandoUsuario(true);
    try {
      if (formUsuario.idusuario) {
        await api.put(`/usuarios/${formUsuario.idusuario}`, formUsuario);
        setMensaje('Usuario actualizado.');
      } else {
        await api.post('/usuarios', formUsuario);
        setMensaje('Usuario creado.');
      }
      setModalUsuario(false);
      await cargarTodo();
      await recargarPerfil();
    } catch (err) {
      setErrorUsuario(err.message);
    } finally {
      setGuardandoUsuario(false);
    }
  };

  const eliminarUsuario = async (u) => {
    if (!window.confirm(`¿Eliminar o dar de baja al usuario "${u.usuario}"?`)) {
      return;
    }
    setMensaje('');
    try {
      const res = await api.del(`/usuarios/${u.idusuario}`);
      setMensaje(res.mensaje);
      await cargarTodo();
    } catch (err) {
      alert(err.message);
    }
  };

  // Acciones Roles y Matriz
  const abrirNuevoRol = () => {
    setFormRol({ idrol: null, nombre: '', descripcion: '' });
    setErrorRol('');
    setModalRol(true);
  };

  const abrirEditarRol = (r) => {
    setFormRol({ idrol: r.idrol, nombre: r.nombre, descripcion: r.descripcion || '' });
    setErrorRol('');
    setModalRol(true);
  };

  const guardarRol = async (e) => {
    e.preventDefault();
    setErrorRol('');
    setGuardandoRol(true);
    try {
      if (formRol.idrol) {
        await api.put(`/roles/${formRol.idrol}`, formRol);
        setMensaje('Rol actualizado.');
      } else {
        await api.post('/roles', formRol);
        setMensaje('Rol creado.');
      }
      setModalRol(false);
      await cargarTodo();
    } catch (err) {
      setErrorRol(err.message);
    } finally {
      setGuardandoRol(false);
    }
  };

  const eliminarRol = async (r) => {
    if (!window.confirm(`¿Eliminar el rol "${r.nombre}"?`)) {
      return;
    }
    setMensaje('');
    try {
      const res = await api.del(`/roles/${r.idrol}`);
      setMensaje(res.mensaje);
      await cargarTodo();
    } catch (err) {
      alert(err.message);
    }
  };

  const alternarPermiso = (idRol, idPermiso) => {
    setMatriz((prev) => {
      const actuales = prev[idRol] || [];
      const existe = actuales.includes(idPermiso);
      const siguientes = existe
        ? actuales.filter((id) => id !== idPermiso)
        : [...actuales, idPermiso];
      return { ...prev, [idRol]: siguientes };
    });
  };

  const guardarPermisosRol = async (idRol) => {
    setGuardandoRolId(idRol);
    setMensaje('');
    try {
      const res = await api.put(`/roles/${idRol}/permisos`, {
        permisos: matriz[idRol] || [],
      });
      setMensaje(res.mensaje);
      await cargarTodo();
      await recargarPerfil();
    } catch (err) {
      alert(err.message);
    } finally {
      setGuardandoRolId(null);
    }
  };

  const columnasUsuarios = [
    { campo: 'nombre', titulo: 'Nombre' },
    { campo: 'usuario', titulo: 'Usuario' },
    { campo: 'correo', titulo: 'Correo' },
    { campo: 'rol', titulo: 'Rol' },
    {
      campo: 'activo',
      titulo: 'Estado',
      render: (u) =>
        u.activo === 1 ? (
          <span className="sisinv-badge sisinv-badge-exito">Activo</span>
        ) : (
          <span className="sisinv-badge sisinv-badge-neutro">Inactivo</span>
        ),
    },
  ];

  return (
    <div>
      <EncabezadoVista
        titulo="Usuarios y roles"
        descripcion="Administración de cuentas, roles y matriz de permisos del sistema"
        acciones={
          pestana === 'usuarios' ? (
            <button type="button" className="btn btn-primary btn-sm" onClick={abrirNuevoUsuario}>
              <i className="bi bi-plus-lg me-1" aria-hidden="true" />
              Nuevo usuario
            </button>
          ) : (
            <button type="button" className="btn btn-primary btn-sm" onClick={abrirNuevoRol}>
              <i className="bi bi-plus-lg me-1" aria-hidden="true" />
              Nuevo rol
            </button>
          )
        }
      />

      {mensaje && (
        <div className="alert alert-success py-2 small d-flex justify-content-between align-items-center">
          <span>{mensaje}</span>
          <button type="button" className="btn-close btn-sm" onClick={() => setMensaje('')} />
        </div>
      )}

      <ul className="nav nav-tabs mb-3">
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${pestana === 'usuarios' ? 'active fw-semibold' : ''}`}
            onClick={() => setPestana('usuarios')}
          >
            Usuarios ({usuarios.length})
          </button>
        </li>
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${pestana === 'roles' ? 'active fw-semibold' : ''}`}
            onClick={() => setPestana('roles')}
          >
            Roles y permisos ({roles.length})
          </button>
        </li>
      </ul>

      {pestana === 'usuarios' && (
        <Tabla
          columnas={columnasUsuarios}
          filas={usuarios}
          claveFila="idusuario"
          cargando={cargando}
          error={errorCarga}
          mensajeVacio="No hay usuarios registrados."
          renderAcciones={(u) => (
            <div className="btn-group btn-group-sm">
              <button
                type="button"
                className="btn btn-outline-secondary"
                title="Editar"
                onClick={() => abrirEditarUsuario(u)}
              >
                <i className="bi bi-pencil" />
              </button>
              <button
                type="button"
                className="btn btn-outline-danger"
                title="Eliminar o dar de baja"
                onClick={() => eliminarUsuario(u)}
              >
                <i className="bi bi-trash" />
              </button>
            </div>
          )}
        />
      )}

      {pestana === 'roles' && (
        <div className="sisinv-card table-responsive">
          {cargando ? (
            <div className="p-4 text-center text-muted small">Cargando matriz de permisos...</div>
          ) : errorCarga ? (
            <div className="alert alert-danger m-3 py-2 small">{errorCarga}</div>
          ) : (
            <table className="table table-sm table-bordered align-middle mb-0">
              <thead>
                <tr>
                  <th style={{ minWidth: '240px' }}>Permiso</th>
                  {roles.map((r) => (
                    <th key={r.idrol} className="text-center" style={{ minWidth: '150px' }}>
                      <div className="fw-bold">{r.nombre}</div>
                      <div className="text-muted fw-normal small">
                        {r.totalusuarios} usuario(s)
                      </div>
                      <div className="mt-1 d-flex justify-content-center gap-1">
                        <button
                          type="button"
                          className="btn btn-outline-secondary btn-sm py-0 px-1"
                          title="Editar rol"
                          onClick={() => abrirEditarRol(r)}
                        >
                          <i className="bi bi-pencil" />
                        </button>
                        {r.nombre !== 'Administrador' && (
                          <button
                            type="button"
                            className="btn btn-outline-danger btn-sm py-0 px-1"
                            title="Eliminar rol"
                            onClick={() => eliminarRol(r)}
                          >
                            <i className="bi bi-trash" />
                          </button>
                        )}
                      </div>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {permisos.map((p) => (
                  <tr key={p.idpermiso}>
                    <td>
                      <div className="fw-semibold small">{p.clave}</div>
                      <div className="text-muted small">{p.descripcion}</div>
                    </td>
                    {roles.map((r) => {
                      const marcado = (matriz[r.idrol] || []).includes(p.idpermiso);
                      return (
                        <td key={r.idrol} className="text-center">
                          <input
                            type="checkbox"
                            className="form-check-input"
                            aria-label={`${r.nombre} - ${p.clave}`}
                            checked={marcado}
                            onChange={() => alternarPermiso(r.idrol, p.idpermiso)}
                          />
                        </td>
                      );
                    })}
                  </tr>
                ))}
              </tbody>
              <tfoot>
                <tr>
                  <td className="small text-muted">Guardar cambios por rol</td>
                  {roles.map((r) => (
                    <td key={r.idrol} className="text-center">
                      <button
                        type="button"
                        className="btn btn-primary btn-sm"
                        disabled={guardandoRolId === r.idrol}
                        onClick={() => guardarPermisosRol(r.idrol)}
                      >
                        {guardandoRolId === r.idrol ? 'Guardando...' : 'Guardar'}
                      </button>
                    </td>
                  ))}
                </tr>
              </tfoot>
            </table>
          )}
        </div>
      )}

      {/* Modal Usuario */}
      <Formulario
        abierto={modalUsuario}
        titulo={formUsuario.idusuario ? 'Editar usuario' : 'Nuevo usuario'}
        onCerrar={() => setModalUsuario(false)}
        onSubmit={guardarUsuario}
        enviando={guardandoUsuario}
        error={errorUsuario}
      >
        <div className="mb-2">
          <label htmlFor="u-nombre" className="form-label small fw-semibold">
            Nombre completo
          </label>
          <input
            id="u-nombre"
            type="text"
            className="form-control form-control-sm"
            value={formUsuario.nombre}
            onChange={(e) => setFormUsuario({ ...formUsuario, nombre: e.target.value })}
            minLength={3}
            maxLength={120}
            pattern="[\p{L}\p{M}0-9 .,&()'/+#_-]+"
            title="Usa de 3 a 120 caracteres e incluye al menos dos letras."
            required
          />
          <div className="form-text small">De 3 a 120 caracteres, al menos dos letras; evita repetir una letra cuatro veces seguidas.</div>
        </div>

        <div className="row g-2 mb-2">
          <div className="col-sm-6">
            <label htmlFor="u-usuario" className="form-label small fw-semibold">
              Usuario
            </label>
            <input
              id="u-usuario"
              type="text"
              className="form-control form-control-sm"
              value={formUsuario.usuario}
              onChange={(e) => setFormUsuario({ ...formUsuario, usuario: e.target.value })}
              minLength={3}
              maxLength={50}
              pattern="[a-zA-Z0-9._-]{3,50}"
              title="Usa de 3 a 50 letras, números, punto, guion o guion bajo."
              required
            />
            <div className="form-text small">De 3 a 50 caracteres: letras, números, punto, guion o guion bajo.</div>
          </div>
          <div className="col-sm-6">
            <label htmlFor="u-correo" className="form-label small fw-semibold">
              Correo electrónico
            </label>
            <input
              id="u-correo"
              type="email"
              className="form-control form-control-sm"
              value={formUsuario.correo}
              onChange={(e) => setFormUsuario({ ...formUsuario, correo: e.target.value })}
              maxLength={150}
              title="El correo no debe exceder 150 caracteres."
              required
            />
          </div>
        </div>

        <div className="row g-2 mb-2">
          <div className="col-sm-6">
            <label htmlFor="u-rol" className="form-label small fw-semibold">
              Rol
            </label>
            <select
              id="u-rol"
              className="form-select form-select-sm"
              value={formUsuario.idrol}
              onChange={(e) => setFormUsuario({ ...formUsuario, idrol: Number(e.target.value) })}
              required
            >
              {roles.map((r) => (
                <option key={r.idrol} value={r.idrol}>
                  {r.nombre}
                </option>
              ))}
            </select>
          </div>

          <div className="col-sm-6">
            <label htmlFor="u-activo" className="form-label small fw-semibold">
              Estado
            </label>
            <select
              id="u-activo"
              className="form-select form-select-sm"
              value={formUsuario.activo}
              onChange={(e) => setFormUsuario({ ...formUsuario, activo: Number(e.target.value) })}
            >
              <option value={1}>Activo</option>
              <option value={0}>Inactivo</option>
            </select>
          </div>
        </div>

        <div className="mb-1">
          <label htmlFor="u-clave" className="form-label small fw-semibold">
            {formUsuario.idusuario
              ? 'Nueva contraseña (dejar vacío para conservar actual)'
              : 'Contraseña (mínimo 8 caracteres, mayúscula, minúscula y dígito)'}
          </label>
          <input
            id="u-clave"
            type="password"
            className="form-control form-control-sm"
            value={formUsuario.contrasena}
            onChange={(e) => setFormUsuario({ ...formUsuario, contrasena: e.target.value })}
            minLength={formUsuario.idusuario ? undefined : 8}
            maxLength={72}
            pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,72}"
            title="Debe tener al menos 8 caracteres, una mayúscula, una minúscula y un dígito."
            required={!formUsuario.idusuario}
          />
          <div className="form-text small">Al menos 8 caracteres, una mayúscula, una minúscula y un dígito; máximo 72 bytes.</div>
        </div>
      </Formulario>

      {/* Modal Rol */}
      <Formulario
        abierto={modalRol}
        titulo={formRol.idrol ? 'Editar rol' : 'Nuevo rol'}
        onCerrar={() => setModalRol(false)}
        onSubmit={guardarRol}
        enviando={guardandoRol}
        error={errorRol}
      >
        <div className="mb-2">
          <label htmlFor="r-nombre" className="form-label small fw-semibold">
            Nombre del rol
          </label>
          <input
            id="r-nombre"
            type="text"
            className="form-control form-control-sm"
            value={formRol.nombre}
            onChange={(e) => setFormRol({ ...formRol, nombre: e.target.value })}
            minLength={3}
            maxLength={100}
            pattern="[\p{L}\p{M}0-9 .,&()'/+#_-]+"
            title="Usa de 3 a 100 caracteres e incluye letras."
            required
          />
          <div className="form-text small">De 3 a 100 caracteres; debe incluir letras y no repetir letras cuatro veces seguidas.</div>
        </div>
        <div className="mb-1">
          <label htmlFor="r-desc" className="form-label small fw-semibold">
            Descripción
          </label>
          <input
            id="r-desc"
            type="text"
            className="form-control form-control-sm"
            value={formRol.descripcion}
            onChange={(e) => setFormRol({ ...formRol, descripcion: e.target.value })}
            maxLength={255}
          />
        </div>
      </Formulario>
    </div>
  );
}