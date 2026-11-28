import { useCallback, useEffect, useState } from 'react';
import { api } from '../api';
import { useAuth } from '../auth';
import EncabezadoVista from '../componentes/EncabezadoVista';
import Formulario from '../componentes/Formulario';
import Tabla from '../componentes/Tabla';

function formatoMoneda(valor) {
  return Number(valor || 0).toLocaleString('es-MX', {
    style: 'currency',
    currency: 'MXN',
  });
}

function formatoCantidad(valor) {
  return Number(valor || 0).toLocaleString('es-MX', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  });
}

function unidadPermiteDecimal(unidad) {
  return ['kg', 'litro', 'metro', 'gramo'].includes(String(unidad || '').trim().toLowerCase());
}

export default function Productos() {
  const { puede, preferencias } = useAuth();
  const puedeEditar = puede('productos.editar');
  const limite = Number(preferencias?.filaspagina) > 0 ? Number(preferencias.filaspagina) : 10;

  const [filas, setFilas] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);

  const [categorias, setCategorias] = useState([]);
  const [proveedores, setProveedores] = useState([]);

  const [busqueda, setBusqueda] = useState('');
  const [filtroCategoria, setFiltroCategoria] = useState('');
  const [filtroEstado, setFiltroEstado] = useState('');

  const [cargando, setCargando] = useState(true);
  const [errorCarga, setErrorCarga] = useState('');
  const [mensaje, setMensaje] = useState('');

  // Modal alta/edición
  const [modalAbierto, setModalAbierto] = useState(false);
  const [enviando, setEnviando] = useState(false);
  const [errorForm, setErrorForm] = useState('');
  const [form, setForm] = useState({
    idproducto: null,
    idcategoria: '',
    idproveedor: '',
    nombre: '',
    codigobarras: '',
    unidadmedida: 'Pieza',
    costo: '',
    precio: '',
    stockminimo: '0',
    stockmaximo: '0',
    activo: 1,
  });

  // Modal existencias por almacén
  const [modalStock, setModalStock] = useState(false);
  const [cargandoStock, setCargandoStock] = useState(false);
  const [detalleStock, setDetalleStock] = useState(null);

  const cargarAuxiliares = useCallback(async () => {
    try {
      const [cats, provs] = await Promise.all([
        api.get('/categorias'),
        api.get('/proveedores'),
      ]);
      setCategorias(cats);
      setProveedores(provs);
    } catch {
      // Si el rol no tiene catalogos.ver, los selectores quedan vacíos sin bloquear la vista
    }
  }, []);

  const cargarProductos = useCallback(
    async (paginaActual = page) => {
      setCargando(true);
      setErrorCarga('');
      try {
        const params = new URLSearchParams();
        if (busqueda.trim() !== '') params.set('q', busqueda.trim());
        if (filtroCategoria !== '') params.set('idcategoria', filtroCategoria);
        if (filtroEstado !== '') params.set('activo', filtroEstado);
        params.set('page', String(paginaActual));
        params.set('limite', String(limite));

        const datos = await api.get(`/productos?${params.toString()}`);
        setFilas(datos.filas || []);
        setTotal(Number(datos.total || 0));
      } catch (err) {
        setErrorCarga(err.message);
      } finally {
        setCargando(false);
      }
    },
    [busqueda, filtroCategoria, filtroEstado, limite, page]
  );

  useEffect(() => {
    cargarAuxiliares();
  }, [cargarAuxiliares]);

  useEffect(() => {
    cargarProductos(page);
  }, [cargarProductos, page]);

  const manejarFiltrar = (e) => {
    e.preventDefault();
    if (page === 1) {
      cargarProductos(1);
    } else {
      setPage(1);
    }
  };

  const limpiarFiltros = () => {
    setBusqueda('');
    setFiltroCategoria('');
    setFiltroEstado('');
    setPage(1);
  };

  const abrirNuevo = () => {
    setForm({
      idproducto: null,
      idcategoria: categorias[0]?.idcategoria || '',
      idproveedor: '',
      nombre: '',
      codigobarras: '',
      unidadmedida: 'Pieza',
      costo: '',
      precio: '',
      stockminimo: '5',
      stockmaximo: '50',
      activo: 1,
    });
    setErrorForm('');
    setModalAbierto(true);
  };

  const abrirEditar = (p) => {
    setForm({
      idproducto: p.idproducto,
      idcategoria: p.idcategoria,
      idproveedor: p.idproveedor ?? '',
      nombre: p.nombre,
      codigobarras: p.codigobarras || '',
      unidadmedida: p.unidadmedida || '',
      costo: String(p.costo),
      precio: String(p.precio),
      stockminimo: String(p.stockminimo),
      stockmaximo: String(p.stockmaximo),
      activo: p.activo,
    });
    setErrorForm('');
    setModalAbierto(true);
  };

  const guardarProducto = async (e) => {
    e.preventDefault();
    setErrorForm('');
    setEnviando(true);
    try {
      if (form.idproducto) {
        await api.put(`/productos/${form.idproducto}`, form);
        setMensaje('Producto actualizado.');
      } else {
        await api.post('/productos', form);
        setMensaje('Producto registrado.');
      }
      setModalAbierto(false);
      await cargarProductos(page);
    } catch (err) {
      setErrorForm(err.message);
    } finally {
      setEnviando(false);
    }
  };

  const eliminarProducto = async (p) => {
    if (!window.confirm(`¿Eliminar o dar de baja "${p.nombre}"?`)) {
      return;
    }
    setMensaje('');
    try {
      const res = await api.del(`/productos/${p.idproducto}`);
      setMensaje(res.mensaje);
      await cargarProductos(page);
    } catch (err) {
      alert(err.message);
    }
  };

  const verExistencias = async (p) => {
    setModalStock(true);
    setCargandoStock(true);
    setDetalleStock(null);
    try {
      const datos = await api.get(`/productos/${p.idproducto}/existencias`);
      setDetalleStock(datos);
    } catch (err) {
      alert(err.message);
      setModalStock(false);
    } finally {
      setCargandoStock(false);
    }
  };

  const gananciaCalculada = (Number(form.precio || 0) - Number(form.costo || 0)).toFixed(2);
  const pasoStock = unidadPermiteDecimal(form.unidadmedida) ? '0.001' : '1';
  const totalPaginas = Math.max(1, Math.ceil(total / limite));

  const columnas = [
    {
      campo: 'nombre',
      titulo: 'Producto',
      render: (p) => (
        <div>
          <div className="fw-semibold">{p.nombre}</div>
          <div className="small text-muted">
            {p.codigobarras ? `Código: ${p.codigobarras}` : 'Sin código'}
            {p.unidadmedida ? ` · ${p.unidadmedida}` : ''}
          </div>
        </div>
      ),
    },
    { campo: 'categoria', titulo: 'Categoría' },
    {
      campo: 'proveedor',
      titulo: 'Proveedor',
      render: (p) => p.proveedor || <span className="text-muted">—</span>,
    },
    {
      campo: 'costo',
      titulo: 'Costo',
      clase: 'text-end',
      render: (p) => formatoMoneda(p.costo),
    },
    {
      campo: 'precio',
      titulo: 'Precio',
      clase: 'text-end',
      render: (p) => (
        <div>
          <div>{formatoMoneda(p.precio)}</div>
          <div className="small text-muted">Ganancia: {formatoMoneda(p.ganancia)}</div>
        </div>
      ),
    },
    {
      campo: 'stocktotal',
      titulo: 'Existencia total',
      clase: 'text-end',
      render: (p) => (
        <div>
          <span className="fw-semibold">{formatoCantidad(p.stocktotal)}</span>
          {p.almacenesbajo > 0 && (
            <div className="mt-1">
              <span className="sisinv-badge sisinv-badge-aviso">
                Bajo mínimo ({p.almacenesbajo} alm.)
              </span>
            </div>
          )}
        </div>
      ),
    },
    {
      campo: 'activo',
      titulo: 'Estado',
      render: (p) =>
        p.activo === 1 ? (
          <span className="sisinv-badge sisinv-badge-exito">Activo</span>
        ) : (
          <span className="sisinv-badge sisinv-badge-neutro">Inactivo</span>
        ),
    },
  ];

  return (
    <div>
      <EncabezadoVista
        titulo="Productos"
        descripcion={`Catálogo de artículos, precios y existencias calculadas por almacén (${total} registros)`}
        acciones={
          puedeEditar ? (
            <button type="button" className="btn btn-primary btn-sm" onClick={abrirNuevo}>
              <i className="bi bi-plus-lg me-1" aria-hidden="true" />
              Nuevo producto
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

      <form onSubmit={manejarFiltrar} className="sisinv-card p-3 mb-3">
        <div className="row g-2 align-items-end">
          <div className="col-md-4">
            <label htmlFor="f-q" className="form-label small fw-semibold">
              Buscar por nombre o código
            </label>
            <input
              id="f-q"
              type="text"
              className="form-control form-control-sm"
              placeholder="Ej. Cuaderno o 7501..."
              value={busqueda}
              onChange={(e) => setBusqueda(e.target.value)}
            />
          </div>

          <div className="col-md-3">
            <label htmlFor="f-cat" className="form-label small fw-semibold">
              Categoría
            </label>
            <select
              id="f-cat"
              className="form-select form-select-sm"
              value={filtroCategoria}
              onChange={(e) => {
                setFiltroCategoria(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Todas las categorías</option>
              {categorias.map((c) => (
                <option key={c.idcategoria} value={c.idcategoria}>
                  {c.nombre}
                </option>
              ))}
            </select>
          </div>

          <div className="col-md-2">
            <label htmlFor="f-est" className="form-label small fw-semibold">
              Estado
            </label>
            <select
              id="f-est"
              className="form-select form-select-sm"
              value={filtroEstado}
              onChange={(e) => {
                setFiltroEstado(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Todos</option>
              <option value="1">Activos</option>
              <option value="0">Inactivos</option>
            </select>
          </div>

          <div className="col-md-3 d-flex gap-2">
            <button type="submit" className="btn btn-primary btn-sm flex-grow-1">
              Filtrar
            </button>
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm"
              onClick={limpiarFiltros}
            >
              Limpiar
            </button>
          </div>
        </div>
      </form>

      <Tabla
        columnas={columnas}
        filas={filas}
        claveFila="idproducto"
        cargando={cargando}
        error={errorCarga}
        mensajeVacio="No hay productos que coincidan con el filtro."
        renderAcciones={(p) => (
          <div className="btn-group btn-group-sm">
            <button
              type="button"
              className="btn btn-outline-secondary"
              title="Existencias por almacén"
              onClick={() => verExistencias(p)}
            >
              <i className="bi bi-boxes" />
            </button>
            {puedeEditar && (
              <>
                <button
                  type="button"
                  className="btn btn-outline-secondary"
                  title="Editar producto"
                  onClick={() => abrirEditar(p)}
                >
                  <i className="bi bi-pencil" />
                </button>
                <button
                  type="button"
                  className="btn btn-outline-danger"
                  title="Dar de baja o eliminar"
                  onClick={() => eliminarProducto(p)}
                >
                  <i className="bi bi-trash" />
                </button>
              </>
            )}
          </div>
        )}
      />

      {total > 0 && (
        <div className="d-flex justify-content-between align-items-center mt-3 small">
          <span className="text-muted">
            Página {page} de {totalPaginas} ({total} productos)
          </span>
          <div className="btn-group btn-group-sm">
            <button
              type="button"
              className="btn btn-outline-secondary"
              disabled={page <= 1 || cargando}
              onClick={() => setPage((prev) => Math.max(1, prev - 1))}
            >
              Anterior
            </button>
            <button
              type="button"
              className="btn btn-outline-secondary"
              disabled={page >= totalPaginas || cargando}
              onClick={() => setPage((prev) => Math.min(totalPaginas, prev + 1))}
            >
              Siguiente
            </button>
          </div>
        </div>
      )}

      {/* Modal Crear / Editar Producto */}
      <Formulario
        abierto={modalAbierto}
        titulo={form.idproducto ? 'Editar producto' : 'Nuevo producto'}
        onCerrar={() => setModalAbierto(false)}
        onSubmit={guardarProducto}
        enviando={enviando}
        error={errorForm}
        ancho="modal-lg"
      >
        <div className="row g-2 mb-2">
          <div className="col-md-8">
            <label htmlFor="p-nombre" className="form-label small fw-semibold">
              Nombre del producto
            </label>
            <input
              id="p-nombre"
              type="text"
              className="form-control form-control-sm"
              value={form.nombre}
              onChange={(e) => setForm({ ...form, nombre: e.target.value })}
              minLength={3}
              maxLength={200}
              pattern="[\p{L}\p{M}0-9 .,&()'/+#_-]+"
              title="Usa de 3 a 200 caracteres, incluye letras y evita repetir una letra cuatro veces seguidas."
              required
            />
            <div className="form-text small">De 3 a 200 caracteres; debe incluir letras y no repetir letras cuatro veces seguidas.</div>
          </div>
          <div className="col-md-4">
            <label htmlFor="p-codigo" className="form-label small fw-semibold">
              Código de barras
            </label>
            <input
              id="p-codigo"
              type="text"
              className="form-control form-control-sm"
              value={form.codigobarras}
              onChange={(e) => setForm({ ...form, codigobarras: e.target.value })}
              minLength={3}
              maxLength={100}
              pattern="[A-Za-z0-9_-]{3,100}"
              title="Usa de 3 a 100 letras, números, guiones o guiones bajos."
            />
            <div className="form-text small">Opcional; de 3 a 100 letras, números, guiones o guiones bajos.</div>
          </div>
        </div>

        <div className="row g-2 mb-2">
          <div className="col-md-5">
            <label htmlFor="p-cat" className="form-label small fw-semibold">
              Categoría
            </label>
            <select
              id="p-cat"
              className="form-select form-select-sm"
              value={form.idcategoria}
              onChange={(e) => setForm({ ...form, idcategoria: e.target.value })}
              required
            >
              <option value="">Selecciona categoría</option>
              {categorias.map((c) => (
                <option key={c.idcategoria} value={c.idcategoria}>
                  {c.nombre}
                </option>
              ))}
            </select>
          </div>

          <div className="col-md-5">
            <label htmlFor="p-prov" className="form-label small fw-semibold">
              Proveedor habitual
            </label>
            <select
              id="p-prov"
              className="form-select form-select-sm"
              value={form.idproveedor}
              onChange={(e) => setForm({ ...form, idproveedor: e.target.value })}
            >
              <option value="">Sin proveedor asignado</option>
              {proveedores.map((pr) => (
                <option
                  key={pr.idproveedor}
                  value={pr.idproveedor}
                  disabled={pr.activo !== 1 && Number(form.idproveedor) !== pr.idproveedor}
                >
                  {pr.nombre} {pr.activo !== 1 ? '(Inactivo)' : ''}
                </option>
              ))}
            </select>
          </div>

          <div className="col-md-2">
            <label htmlFor="p-unidad" className="form-label small fw-semibold">
              Unidad
            </label>
            <input
              id="p-unidad"
              type="text"
              className="form-control form-control-sm"
              placeholder="Pieza, Kg..."
              value={form.unidadmedida}
              onChange={(e) => setForm({ ...form, unidadmedida: e.target.value })}
              maxLength={30}
            />
            <div className="form-text small">Pieza, Caja y Paquete usan cantidades enteras; Kg, Litro, Metro y Gramo admiten 3 decimales.</div>
          </div>
        </div>

        <div className="row g-2 mb-2">
          <div className="col-md-4">
            <label htmlFor="p-costo" className="form-label small fw-semibold">
              Costo ($)
            </label>
            <input
              id="p-costo"
              type="number"
              step="0.01"
              min="0.01"
              max="9999999999.99"
              className="form-control form-control-sm"
              value={form.costo}
              onChange={(e) => setForm({ ...form, costo: e.target.value })}
              required
            />
            <div className="form-text small">Debe ser mayor que cero y tener hasta 2 decimales.</div>
          </div>
          <div className="col-md-4">
            <label htmlFor="p-precio" className="form-label small fw-semibold">
              Precio venta ($)
            </label>
            <input
              id="p-precio"
              type="number"
              step="0.01"
              min="0.01"
              max="9999999999.99"
              className="form-control form-control-sm"
              value={form.precio}
              onChange={(e) => setForm({ ...form, precio: e.target.value })}
              required
            />
            <div className="form-text small">Debe ser mayor que cero y tener hasta 2 decimales.</div>
          </div>
          <div className="col-md-4">
            <label htmlFor="p-ganancia" className="form-label small fw-semibold">
              Ganancia calculada ($)
            </label>
            <input
              id="p-ganancia"
              type="text"
              className="form-control form-control-sm sisinv-campo-lectura sisinv-tabular"
              value={gananciaCalculada}
              readOnly
            />
          </div>
        </div>

        <div className="row g-2">
          <div className="col-md-4">
            <label htmlFor="p-min" className="form-label small fw-semibold">
              Stock mínimo por almacén
            </label>
            <input
              id="p-min"
              type="number"
              step={pasoStock}
              min="0"
              max="999999999.999"
              className="form-control form-control-sm"
              value={form.stockminimo}
              onChange={(e) => setForm({ ...form, stockminimo: e.target.value })}
            />
            <div className="form-text small">Debe ser entero o usar hasta 3 decimales según la unidad.</div>
          </div>
          <div className="col-md-4">
            <label htmlFor="p-max" className="form-label small fw-semibold">
              Stock máximo
            </label>
            <input
              id="p-max"
              type="number"
              step={pasoStock}
              min={form.stockminimo || '0'}
              max="999999999.999"
              className="form-control form-control-sm"
              value={form.stockmaximo}
              onChange={(e) => setForm({ ...form, stockmaximo: e.target.value })}
            />
            <div className="form-text small">No puede ser menor que el stock mínimo.</div>
          </div>
          <div className="col-md-4">
            <label htmlFor="p-activo" className="form-label small fw-semibold">
              Estado
            </label>
            <select
              id="p-activo"
              className="form-select form-select-sm"
              value={form.activo}
              onChange={(e) => setForm({ ...form, activo: Number(e.target.value) })}
            >
              <option value={1}>Activo</option>
              <option value={0}>Inactivo</option>
            </select>
          </div>
        </div>
      </Formulario>

      {/* Modal Existencias por almacén */}
      {modalStock && (
        <>
          <div className="modal-backdrop fade show" />
          <div
            className="modal fade show d-block"
            tabIndex="-1"
            role="dialog"
            aria-modal="true"
            onClick={(e) => {
              if (e.target === e.currentTarget) setModalStock(false);
            }}
          >
            <div className="modal-dialog modal-dialog-centered">
              <div className="modal-content">
                <div className="modal-header py-2">
                  <h2 className="modal-title h6 fw-bold">
                    Existencias por almacén
                  </h2>
                  <button
                    type="button"
                    className="btn-close"
                    aria-label="Cerrar"
                    onClick={() => setModalStock(false)}
                  />
                </div>
                <div className="modal-body">
                  {cargandoStock || !detalleStock ? (
                    <div className="text-center text-muted small py-3">
                      Consultando existencias...
                    </div>
                  ) : (
                    <>
                      <div className="mb-2">
                        <div className="fw-bold">{detalleStock.producto.nombre}</div>
                        <div className="small text-muted">
                          Umbral mínimo por almacén:{' '}
                          <strong>{formatoCantidad(detalleStock.producto.stockminimo)}</strong>{' '}
                          {detalleStock.producto.unidadmedida || ''}
                        </div>
                      </div>

                      <div className="table-responsive">
                        <table className="table table-sm table-bordered align-middle mb-0">
                          <thead>
                            <tr>
                              <th>Almacén</th>
                              <th className="text-end">Existencia</th>
                              <th>Estado</th>
                            </tr>
                          </thead>
                          <tbody>
                            {detalleStock.existencias.map((ex) => {
                              const bajo =
                                ex.activo === 1 &&
                                detalleStock.producto.stockminimo > 0 &&
                                ex.cantidad < detalleStock.producto.stockminimo;
                              return (
                                <tr key={ex.idalmacen}>
                                  <td>
                                    <div>{ex.almacen}</div>
                                    {ex.ubicacion && (
                                      <div className="small text-muted">{ex.ubicacion}</div>
                                    )}
                                  </td>
                                  <td className="text-end fw-semibold">
                                    {formatoCantidad(ex.cantidad)}
                                  </td>
                                  <td>
                                    {ex.activo !== 1 ? (
                                      <span className="sisinv-badge sisinv-badge-neutro">Inactivo</span>
                                    ) : bajo ? (
                                      <span className="sisinv-badge sisinv-badge-aviso">Bajo mínimo</span>
                                    ) : (
                                      <span className="sisinv-badge sisinv-badge-exito">Normal</span>
                                    )}
                                  </td>
                                </tr>
                              );
                            })}
                          </tbody>
                          <tfoot>
                            <tr>
                              <th>Total en inventario</th>
                              <th className="text-end">
                                {formatoCantidad(
                                  detalleStock.existencias.reduce(
                                    (acc, item) => acc + Number(item.cantidad || 0),
                                    0
                                  )
                                )}
                              </th>
                              <th />
                            </tr>
                          </tfoot>
                        </table>
                      </div>
                    </>
                  )}
                </div>
                <div className="modal-footer py-2">
                  <button
                    type="button"
                    className="btn btn-secondary btn-sm"
                    onClick={() => setModalStock(false)}
                  >
                    Cerrar
                  </button>
                </div>
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  );
}