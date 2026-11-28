import { useCallback, useEffect, useState } from 'react';
import { api } from '../api';
import { useAuth } from '../auth';
import EncabezadoVista from '../componentes/EncabezadoVista';
import Formulario from '../componentes/Formulario';
import Tabla from '../componentes/Tabla';

export default function Catalogos() {
  const { puede } = useAuth();
  const puedeEditar = puede('catalogos.editar');

  const [pestana, setPestana] = useState('categorias');
  const [categorias, setCategorias] = useState([]);
  const [almacenes, setAlmacenes] = useState([]);
  const [proveedores, setProveedores] = useState([]);

  const [cargando, setCargando] = useState(true);
  const [errorCarga, setErrorCarga] = useState('');
  const [mensaje, setMensaje] = useState('');

  // Modal Categoría
  const [modalCat, setModalCat] = useState(false);
  const [formCat, setFormCat] = useState({ idcategoria: null, nombre: '', descripcion: '' });
  const [errorCat, setErrorCat] = useState('');
  const [guardandoCat, setGuardandoCat] = useState(false);

  // Modal Almacén
  const [modalAlm, setModalAlm] = useState(false);
  const [formAlm, setFormAlm] = useState({ idalmacen: null, nombre: '', ubicacion: '', activo: 1 });
  const [errorAlm, setErrorAlm] = useState('');
  const [guardandoAlm, setGuardandoAlm] = useState(false);

  // Modal Proveedor
  const [modalProv, setModalProv] = useState(false);
  const [formProv, setFormProv] = useState({
    idproveedor: null,
    nombre: '',
    telefono: '',
    direccion: '',
    activo: 1,
  });
  const [errorProv, setErrorProv] = useState('');
  const [guardandoProv, setGuardandoProv] = useState(false);

  const cargarTodo = useCallback(async () => {
    setCargando(true);
    setErrorCarga('');
    try {
      const [cats, alms, provs] = await Promise.all([
        api.get('/categorias'),
        api.get('/almacenes'),
        api.get('/proveedores'),
      ]);
      setCategorias(cats);
      setAlmacenes(alms);
      setProveedores(provs);
    } catch (err) {
      setErrorCarga(err.message);
    } finally {
      setCargando(false);
    }
  }, []);

  useEffect(() => {
    cargarTodo();
  }, [cargarTodo]);

  // ==================== CATEGORÍAS ====================
  const abrirNuevaCat = () => {
    setFormCat({ idcategoria: null, nombre: '', descripcion: '' });
    setErrorCat('');
    setModalCat(true);
  };

  const abrirEditarCat = (c) => {
    setFormCat({
      idcategoria: c.idcategoria,
      nombre: c.nombre,
      descripcion: c.descripcion || '',
    });
    setErrorCat('');
    setModalCat(true);
  };

  const guardarCat = async (e) => {
    e.preventDefault();
    setErrorCat('');
    setGuardandoCat(true);
    try {
      if (formCat.idcategoria) {
        await api.put(`/categorias/${formCat.idcategoria}`, formCat);
        setMensaje('Categoría actualizada.');
      } else {
        await api.post('/categorias', formCat);
        setMensaje('Categoría creada.');
      }
      setModalCat(false);
      await cargarTodo();
    } catch (err) {
      setErrorCat(err.message);
    } finally {
      setGuardandoCat(false);
    }
  };

  const eliminarCat = async (c) => {
    if (!window.confirm(`¿Eliminar la categoría "${c.nombre}"?`)) return;
    setMensaje('');
    try {
      const res = await api.del(`/categorias/${c.idcategoria}`);
      setMensaje(res.mensaje);
      await cargarTodo();
    } catch (err) {
      alert(err.message);
    }
  };

  // ==================== ALMACENES ====================
  const abrirNuevoAlm = () => {
    setFormAlm({ idalmacen: null, nombre: '', ubicacion: '', activo: 1 });
    setErrorAlm('');
    setModalAlm(true);
  };

  const abrirEditarAlm = (a) => {
    setFormAlm({
      idalmacen: a.idalmacen,
      nombre: a.nombre,
      ubicacion: a.ubicacion || '',
      activo: a.activo,
    });
    setErrorAlm('');
    setModalAlm(true);
  };

  const guardarAlm = async (e) => {
    e.preventDefault();
    setErrorAlm('');
    setGuardandoAlm(true);
    try {
      if (formAlm.idalmacen) {
        await api.put(`/almacenes/${formAlm.idalmacen}`, formAlm);
        setMensaje('Almacén actualizado.');
      } else {
        await api.post('/almacenes', formAlm);
        setMensaje('Almacén creado.');
      }
      setModalAlm(false);
      await cargarTodo();
    } catch (err) {
      setErrorAlm(err.message);
    } finally {
      setGuardandoAlm(false);
    }
  };

  const eliminarAlm = async (a) => {
    if (!window.confirm(`¿Eliminar o desactivar el almacén "${a.nombre}"?`)) return;
    setMensaje('');
    try {
      const res = await api.del(`/almacenes/${a.idalmacen}`);
      setMensaje(res.mensaje);
      await cargarTodo();
    } catch (err) {
      alert(err.message);
    }
  };

  // ==================== PROVEEDORES ====================
  const abrirNuevoProv = () => {
    setFormProv({ idproveedor: null, nombre: '', telefono: '', direccion: '', activo: 1 });
    setErrorProv('');
    setModalProv(true);
  };

  const abrirEditarProv = (pr) => {
    setFormProv({
      idproveedor: pr.idproveedor,
      nombre: pr.nombre,
      telefono: pr.telefono || '',
      direccion: pr.direccion || '',
      activo: pr.activo,
    });
    setErrorProv('');
    setModalProv(true);
  };

  const guardarProv = async (e) => {
    e.preventDefault();
    setErrorProv('');
    setGuardandoProv(true);
    try {
      if (formProv.idproveedor) {
        await api.put(`/proveedores/${formProv.idproveedor}`, formProv);
        setMensaje('Proveedor actualizado.');
      } else {
        await api.post('/proveedores', formProv);
        setMensaje('Proveedor creado.');
      }
      setModalProv(false);
      await cargarTodo();
    } catch (err) {
      setErrorProv(err.message);
    } finally {
      setGuardandoProv(false);
    }
  };

  const eliminarProv = async (pr) => {
    if (!window.confirm(`¿Eliminar el proveedor "${pr.nombre}"?`)) return;
    setMensaje('');
    try {
      const res = await api.del(`/proveedores/${pr.idproveedor}`);
      setMensaje(res.mensaje);
      await cargarTodo();
    } catch (err) {
      alert(err.message);
    }
  };

  const colCategorias = [
    { campo: 'nombre', titulo: 'Nombre' },
    {
      campo: 'descripcion',
      titulo: 'Descripción',
      render: (c) => c.descripcion || <span className="text-muted">—</span>,
    },
    {
      campo: 'totalproductos',
      titulo: 'Productos',
      clase: 'text-end',
    },
  ];

  const colAlmacenes = [
    { campo: 'nombre', titulo: 'Almacén' },
    {
      campo: 'ubicacion',
      titulo: 'Ubicación',
      render: (a) => a.ubicacion || <span className="text-muted">—</span>,
    },
    {
      campo: 'stocktotal',
      titulo: 'Unidades en stock',
      clase: 'text-end',
      render: (a) =>
        Number(a.stocktotal || 0).toLocaleString('es-MX', {
          minimumFractionDigits: 0,
          maximumFractionDigits: 3,
        }),
    },
    {
      campo: 'activo',
      titulo: 'Estado',
      render: (a) =>
        a.activo === 1 ? (
          <span className="sisinv-badge sisinv-badge-exito">Activo</span>
        ) : (
          <span className="sisinv-badge sisinv-badge-neutro">Inactivo</span>
        ),
    },
  ];

  const colProveedores = [
    { campo: 'nombre', titulo: 'Proveedor' },
    {
      campo: 'telefono',
      titulo: 'Teléfono',
      render: (pr) => pr.telefono || <span className="text-muted">—</span>,
    },
    {
      campo: 'direccion',
      titulo: 'Dirección',
      render: (pr) => pr.direccion || <span className="text-muted">—</span>,
    },
    {
      campo: 'totalproductos',
      titulo: 'Productos',
      clase: 'text-end',
    },
    {
      campo: 'activo',
      titulo: 'Estado',
      render: (pr) =>
        pr.activo === 1 ? (
          <span className="sisinv-badge sisinv-badge-exito">Activo</span>
        ) : (
          <span className="sisinv-badge sisinv-badge-neutro">Inactivo</span>
        ),
    },
  ];

  const abrirNuevoActual = () => {
    if (pestana === 'categorias') abrirNuevaCat();
    else if (pestana === 'almacenes') abrirNuevoAlm();
    else abrirNuevoProv();
  };

  const textoBotonNuevo =
    pestana === 'categorias'
      ? 'Nueva categoría'
      : pestana === 'almacenes'
      ? 'Nuevo almacén'
      : 'Nuevo proveedor';

  return (
    <div>
      <EncabezadoVista
        titulo="Catálogos operativos"
        descripcion="Categorías de productos, almacenes físicos y proveedores"
        acciones={
          puedeEditar ? (
            <button type="button" className="btn btn-primary btn-sm" onClick={abrirNuevoActual}>
              <i className="bi bi-plus-lg me-1" aria-hidden="true" />
              {textoBotonNuevo}
            </button>
          ) : null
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
            className={`nav-link ${pestana === 'categorias' ? 'active fw-semibold' : ''}`}
            onClick={() => setPestana('categorias')}
          >
            Categorías ({categorias.length})
          </button>
        </li>
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${pestana === 'almacenes' ? 'active fw-semibold' : ''}`}
            onClick={() => setPestana('almacenes')}
          >
            Almacenes ({almacenes.length})
          </button>
        </li>
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${pestana === 'proveedores' ? 'active fw-semibold' : ''}`}
            onClick={() => setPestana('proveedores')}
          >
            Proveedores ({proveedores.length})
          </button>
        </li>
      </ul>

      {pestana === 'categorias' && (
        <Tabla
          columnas={colCategorias}
          filas={categorias}
          claveFila="idcategoria"
          cargando={cargando}
          error={errorCarga}
          mensajeVacio="No hay categorías registradas."
          renderAcciones={
            puedeEditar
              ? (c) => (
                  <div className="btn-group btn-group-sm">
                    <button
                      type="button"
                      className="btn btn-outline-secondary"
                      title="Editar"
                      onClick={() => abrirEditarCat(c)}
                    >
                      <i className="bi bi-pencil" />
                    </button>
                    <button
                      type="button"
                      className="btn btn-outline-danger"
                      title="Eliminar"
                      onClick={() => eliminarCat(c)}
                    >
                      <i className="bi bi-trash" />
                    </button>
                  </div>
                )
              : null
          }
        />
      )}

      {pestana === 'almacenes' && (
        <Tabla
          columnas={colAlmacenes}
          filas={almacenes}
          claveFila="idalmacen"
          cargando={cargando}
          error={errorCarga}
          mensajeVacio="No hay almacenes registrados."
          renderAcciones={
            puedeEditar
              ? (a) => (
                  <div className="btn-group btn-group-sm">
                    <button
                      type="button"
                      className="btn btn-outline-secondary"
                      title="Editar"
                      onClick={() => abrirEditarAlm(a)}
                    >
                      <i className="bi bi-pencil" />
                    </button>
                    <button
                      type="button"
                      className="btn btn-outline-danger"
                      title="Eliminar o desactivar"
                      onClick={() => eliminarAlm(a)}
                    >
                      <i className="bi bi-trash" />
                    </button>
                  </div>
                )
              : null
          }
        />
      )}

      {pestana === 'proveedores' && (
        <Tabla
          columnas={colProveedores}
          filas={proveedores}
          claveFila="idproveedor"
          cargando={cargando}
          error={errorCarga}
          mensajeVacio="No hay proveedores registrados."
          renderAcciones={
            puedeEditar
              ? (pr) => (
                  <div className="btn-group btn-group-sm">
                    <button
                      type="button"
                      className="btn btn-outline-secondary"
                      title="Editar"
                      onClick={() => abrirEditarProv(pr)}
                    >
                      <i className="bi bi-pencil" />
                    </button>
                    <button
                      type="button"
                      className="btn btn-outline-danger"
                      title="Eliminar"
                      onClick={() => eliminarProv(pr)}
                    >
                      <i className="bi bi-trash" />
                    </button>
                  </div>
                )
              : null
          }
        />
      )}

      {/* Modal Categoría */}
      <Formulario
        abierto={modalCat}
        titulo={formCat.idcategoria ? 'Editar categoría' : 'Nueva categoría'}
        onCerrar={() => setModalCat(false)}
        onSubmit={guardarCat}
        enviando={guardandoCat}
        error={errorCat}
      >
        <div className="mb-2">
          <label htmlFor="cat-nombre" className="form-label small fw-semibold">
            Nombre
          </label>
          <input
            id="cat-nombre"
            type="text"
            className="form-control form-control-sm"
            value={formCat.nombre}
            onChange={(e) => setFormCat({ ...formCat, nombre: e.target.value })}
            minLength={3}
            maxLength={100}
            pattern="[\p{L}\p{M}0-9 .,&()'/+#_-]+"
            title="Usa de 3 a 100 caracteres e incluye letras."
            required
          />
          <div className="form-text small">De 3 a 100 caracteres; debe incluir letras y no repetir letras cuatro veces seguidas.</div>
        </div>
        <div className="mb-1">
          <label htmlFor="cat-desc" className="form-label small fw-semibold">
            Descripción
          </label>
          <input
            id="cat-desc"
            type="text"
            className="form-control form-control-sm"
            value={formCat.descripcion}
            onChange={(e) => setFormCat({ ...formCat, descripcion: e.target.value })}
            maxLength={255}
          />
        </div>
      </Formulario>

      {/* Modal Almacén */}
      <Formulario
        abierto={modalAlm}
        titulo={formAlm.idalmacen ? 'Editar almacén' : 'Nuevo almacén'}
        onCerrar={() => setModalAlm(false)}
        onSubmit={guardarAlm}
        enviando={guardandoAlm}
        error={errorAlm}
      >
        <div className="mb-2">
          <label htmlFor="alm-nombre" className="form-label small fw-semibold">
            Nombre del almacén
          </label>
          <input
            id="alm-nombre"
            type="text"
            className="form-control form-control-sm"
            value={formAlm.nombre}
            onChange={(e) => setFormAlm({ ...formAlm, nombre: e.target.value })}
            minLength={3}
            maxLength={100}
            pattern="[\p{L}\p{M}0-9 .,&()'/+#_-]+"
            title="Usa de 3 a 100 caracteres e incluye letras."
            required
          />
          <div className="form-text small">De 3 a 100 caracteres; debe incluir letras y no repetir letras cuatro veces seguidas.</div>
        </div>
        <div className="mb-2">
          <label htmlFor="alm-ubicacion" className="form-label small fw-semibold">
            Ubicación
          </label>
          <input
            id="alm-ubicacion"
            type="text"
            className="form-control form-control-sm"
            value={formAlm.ubicacion}
            onChange={(e) => setFormAlm({ ...formAlm, ubicacion: e.target.value })}
            maxLength={255}
          />
        </div>
        <div className="mb-1">
          <label htmlFor="alm-activo" className="form-label small fw-semibold">
            Estado
          </label>
          <select
            id="alm-activo"
            className="form-select form-select-sm"
            value={formAlm.activo}
            onChange={(e) => setFormAlm({ ...formAlm, activo: Number(e.target.value) })}
          >
            <option value={1}>Activo</option>
            <option value={0}>Inactivo</option>
          </select>
        </div>
      </Formulario>

      {/* Modal Proveedor */}
      <Formulario
        abierto={modalProv}
        titulo={formProv.idproveedor ? 'Editar proveedor' : 'Nuevo proveedor'}
        onCerrar={() => setModalProv(false)}
        onSubmit={guardarProv}
        enviando={guardandoProv}
        error={errorProv}
      >
        <div className="mb-2">
          <label htmlFor="prov-nombre" className="form-label small fw-semibold">
            Razón social o nombre
          </label>
          <input
            id="prov-nombre"
            type="text"
            className="form-control form-control-sm"
            value={formProv.nombre}
            onChange={(e) => setFormProv({ ...formProv, nombre: e.target.value })}
            minLength={3}
            maxLength={150}
            pattern="[\p{L}\p{M}0-9 .,&()'/+#_-]+"
            title="Usa de 3 a 150 caracteres e incluye letras."
            required
          />
          <div className="form-text small">De 3 a 150 caracteres; debe incluir letras y no repetir letras cuatro veces seguidas.</div>
        </div>
        <div className="mb-2">
          <label htmlFor="prov-tel" className="form-label small fw-semibold">
            Teléfono
          </label>
          <input
            id="prov-tel"
            type="text"
            className="form-control form-control-sm"
            value={formProv.telefono}
            onChange={(e) => setFormProv({ ...formProv, telefono: e.target.value })}
            maxLength={30}
            minLength={7}
            pattern="[0-9+\-()\s]{7,30}"
            title="Usa de 7 a 30 números, +, -, espacios o paréntesis."
          />
          <div className="form-text small">Opcional; de 7 a 30 números, +, -, espacios o paréntesis.</div>
        </div>
        <div className="mb-2">
          <label htmlFor="prov-dir" className="form-label small fw-semibold">
            Dirección
          </label>
          <input
            id="prov-dir"
            type="text"
            className="form-control form-control-sm"
            value={formProv.direccion}
            onChange={(e) => setFormProv({ ...formProv, direccion: e.target.value })}
            maxLength={255}
          />
        </div>
        <div className="mb-1">
          <label htmlFor="prov-activo" className="form-label small fw-semibold">
            Estado
          </label>
          <select
            id="prov-activo"
            className="form-select form-select-sm"
            value={formProv.activo}
            onChange={(e) => setFormProv({ ...formProv, activo: Number(e.target.value) })}
          >
            <option value={1}>Activo</option>
            <option value={0}>Inactivo</option>
          </select>
        </div>
      </Formulario>
    </div>
  );
}