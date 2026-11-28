import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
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

function BadgeTipo({ tipo }) {
  if (tipo === 'entrada') {
    return <span className="sisinv-badge sisinv-badge-exito">Entrada</span>;
  }
  if (tipo === 'salida') {
    return <span className="sisinv-badge sisinv-badge-peligro">Salida</span>;
  }
  return <span className="sisinv-badge sisinv-badge-aviso">Transferencia</span>;
}

export default function Movimientos() {
  const { puede, preferencias } = useAuth();
  const puedeCrear = puede('movimientos.crear');
  const puedeArchivos = puede('archivos.gestionar');
  const limite = Number(preferencias?.filaspagina) > 0 ? Number(preferencias.filaspagina) : 10;

  const [filas, setFilas] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);

  const [almacenes, setAlmacenes] = useState([]);
  const [proveedores, setProveedores] = useState([]);
  const [productos, setProductos] = useState([]);

  // Filtros
  const [filtroTipo, setFiltroTipo] = useState('');
  const [filtroAlmacen, setFiltroAlmacen] = useState('');
  const [filtroDesde, setFiltroDesde] = useState('');
  const [filtroHasta, setFiltroHasta] = useState('');

  const [cargando, setCargando] = useState(true);
  const [errorCarga, setErrorCarga] = useState('');
  const [mensaje, setMensaje] = useState('');

  // Modal nuevo movimiento
  const [modalNuevo, setModalNuevo] = useState(false);
  const [enviando, setEnviando] = useState(false);
  const [errorForm, setErrorForm] = useState('');
  const [esMerma, setEsMerma] = useState(false);
  const [form, setForm] = useState({
    tipo: 'entrada',
    idalmacenorigen: '',
    idalmacendestino: '',
    idproveedor: '',
    motivo: '',
    detalles: [{ idproducto: '', cantidad: '1' }],
  });

  // Modal detalle movimiento
  const [modalDetalle, setModalDetalle] = useState(false);
  const [cargandoDetalle, setCargandoDetalle] = useState(false);
  const [detalleMov, setDetalleMov] = useState(null);

  const cargarAuxiliares = useCallback(async () => {
    try {
      const [alms, provs, prods] = await Promise.all([
        api.get('/almacenes'),
        api.get('/proveedores'),
        api.get('/productos?activo=1&page=1&limite=100'),
      ]);
      setAlmacenes(alms);
      setProveedores(provs);
      setProductos(prods.filas || []);
    } catch {
      // Si algún catálogo auxiliar falla, la tabla principal sigue operando
    }
  }, []);

  const cargarMovimientos = useCallback(
    async (paginaActual = page) => {
      setCargando(true);
      setErrorCarga('');
      try {
        const params = new URLSearchParams();
        if (filtroTipo !== '') params.set('tipo', filtroTipo);
        if (filtroAlmacen !== '') params.set('idalmacen', filtroAlmacen);
        if (filtroDesde !== '') params.set('desde', filtroDesde);
        if (filtroHasta !== '') params.set('hasta', filtroHasta);
        params.set('page', String(paginaActual));
        params.set('limite', String(limite));

        const datos = await api.get(`/movimientos?${params.toString()}`);
        setFilas(datos.filas || []);
        setTotal(Number(datos.total || 0));
      } catch (err) {
        setErrorCarga(err.message);
      } finally {
        setCargando(false);
      }
    },
    [filtroTipo, filtroAlmacen, filtroDesde, filtroHasta, limite, page]
  );

  useEffect(() => {
    cargarAuxiliares();
  }, [cargarAuxiliares]);

  useEffect(() => {
    cargarMovimientos(page);
  }, [cargarMovimientos, page]);

  const manejarFiltrar = (e) => {
    e.preventDefault();
    if (page === 1) {
      cargarMovimientos(1);
    } else {
      setPage(1);
    }
  };

  const limpiarFiltros = () => {
    setFiltroTipo('');
    setFiltroAlmacen('');
    setFiltroDesde('');
    setFiltroHasta('');
    setPage(1);
  };

  const almacenesActivos = almacenes.filter((a) => a.activo === 1);
  const proveedoresActivos = proveedores.filter((pr) => pr.activo === 1);

  const abrirNuevoMovimiento = () => {
    const almacenPref = String(preferencias?.ultimoalmacen || '');
    const existePref = almacenesActivos.some((a) => String(a.idalmacen) === almacenPref);
    const idInicial = existePref
      ? almacenPref
      : String(almacenesActivos[0]?.idalmacen || '');

    setEsMerma(false);
    setForm({
      tipo: 'entrada',
      idalmacenorigen: idInicial,
      idalmacendestino: idInicial,
      idproveedor: '',
      motivo: '',
      detalles: [{ idproducto: String(productos[0]?.idproducto || ''), cantidad: '1' }],
    });
    setErrorForm('');
    setModalNuevo(true);
  };

  const cambiarTipo = (nuevoTipo) => {
    setEsMerma(false);
    setForm((prev) => {
      const destinoAlterno = almacenesActivos.find(
        (almacen) => String(almacen.idalmacen) !== String(prev.idalmacenorigen)
      );
      return {
        ...prev,
        tipo: nuevoTipo,
        idproveedor: nuevoTipo === 'entrada' ? prev.idproveedor : '',
        idalmacendestino:
          nuevoTipo === 'transferencia' &&
          String(prev.idalmacenorigen) === String(prev.idalmacendestino)
            ? String(destinoAlterno?.idalmacen || '')
            : prev.idalmacendestino,
      };
    });
  };

  const alternarMerma = (marcado) => {
    setEsMerma(marcado);
    setForm((prev) => {
      const sinPrefijo = prev.motivo.replace(/^Merma:\s*/i, '');
      return {
        ...prev,
        motivo: marcado ? `Merma: ${sinPrefijo}` : sinPrefijo,
      };
    });
  };

  const agregarLinea = () => {
    setForm((prev) => ({
      ...prev,
      detalles: [
        ...prev.detalles,
        { idproducto: String(productos[0]?.idproducto || ''), cantidad: '1' },
      ],
    }));
  };

  const quitarLinea = (indice) => {
    setForm((prev) => ({
      ...prev,
      detalles: prev.detalles.filter((_, idx) => idx !== indice),
    }));
  };

  const actualizarLinea = (indice, campo, valor) => {
    setForm((prev) => ({
      ...prev,
      detalles: prev.detalles.map((item, idx) =>
        idx === indice ? { ...item, [campo]: valor } : item
      ),
    }));
  };

  const guardarMovimiento = async (e) => {
    e.preventDefault();
    setErrorForm('');
    setEnviando(true);

    try {
      const motivoFinal =
        form.tipo === 'salida' && esMerma && !/^Merma:/i.test(form.motivo.trim())
          ? `Merma: ${form.motivo.trim()}`
          : form.motivo.trim();

      const payload = {
        tipo: form.tipo,
        idalmacenorigen: form.tipo !== 'entrada' ? form.idalmacenorigen : null,
        idalmacendestino: form.tipo !== 'salida' ? form.idalmacendestino : null,
        idproveedor: form.tipo === 'entrada' ? form.idproveedor : null,
        motivo: motivoFinal,
        detalles: form.detalles.map((d) => ({
          idproducto: d.idproducto,
          cantidad: d.cantidad,
        })),
      };

      const res = await api.post('/movimientos', payload);
      setModalNuevo(false);
      setMensaje(`Movimiento #${res.idmovimiento} registrado correctamente.`);
      await cargarMovimientos(1);
      setPage(1);
    } catch (err) {
      setErrorForm(err.message);
    } finally {
      setEnviando(false);
    }
  };

  const verDetalle = async (m) => {
    setModalDetalle(true);
    setCargandoDetalle(true);
    setDetalleMov(null);
    try {
      const datos = await api.get(`/movimientos/${m.idmovimiento}`);
      setDetalleMov(datos);
    } catch (err) {
      alert(err.message);
      setModalDetalle(false);
    } finally {
      setCargandoDetalle(false);
    }
  };

  const mapaProductos = new Map(productos.map((p) => [String(p.idproducto), p]));
  const totalEstimado = form.detalles.reduce((acc, item) => {
    const prod = mapaProductos.get(String(item.idproducto));
    const costo = prod ? Number(prod.costo || 0) : 0;
    return acc + costo * Number(item.cantidad || 0);
  }, 0);

  const totalPaginas = Math.max(1, Math.ceil(total / limite));

  const columnas = [
    {
      campo: 'idmovimiento',
      titulo: 'Folio',
      render: (m) => <span className="fw-semibold">#{m.idmovimiento}</span>,
    },
    {
      campo: 'fecha',
      titulo: 'Fecha',
      render: (m) => <span className="small">{m.fecha}</span>,
    },
    {
      campo: 'tipo',
      titulo: 'Tipo',
      render: (m) => <BadgeTipo tipo={m.tipo} />,
    },
    {
      campo: 'almacenes',
      titulo: 'Origen / Destino',
      render: (m) => {
        if (m.tipo === 'entrada') {
          return (
            <div className="small">
              <div>Destino: <strong>{m.almacendestino}</strong></div>
              {m.proveedor && <div className="text-muted">Prov: {m.proveedor}</div>}
            </div>
          );
        }
        if (m.tipo === 'salida') {
          return (
            <div className="small">
              Origen: <strong>{m.almacenorigen}</strong>
            </div>
          );
        }
        return (
          <div className="small">
            <strong>{m.almacenorigen}</strong> &rarr; <strong>{m.almacendestino}</strong>
          </div>
        );
      },
    },
    {
      campo: 'motivo',
      titulo: 'Motivo',
      render: (m) => m.motivo || <span className="text-muted">—</span>,
    },
    {
      campo: 'totalunidades',
      titulo: 'Unidades',
      clase: 'text-end',
      render: (m) => (
        <div>
          <div>{formatoCantidad(m.totalunidades)}</div>
          <div className="small text-muted">{m.totallineas} prod.</div>
        </div>
      ),
    },
    {
      campo: 'totalcosto',
      titulo: 'Importe costo',
      clase: 'text-end',
      render: (m) => formatoMoneda(m.totalcosto),
    },
    {
      campo: 'usuario',
      titulo: 'Registró',
      render: (m) => <span className="small">{m.username}</span>,
    },
  ];

  return (
    <div>
      <EncabezadoVista
        titulo="Movimientos de inventario"
        descripcion={`Entradas, salidas y transferencias entre almacenes (${total} movimientos)`}
        acciones={
          puedeCrear ? (
            <button type="button" className="btn btn-primary btn-sm" onClick={abrirNuevoMovimiento}>
              <i className="bi bi-plus-lg me-1" aria-hidden="true" />
              Nuevo movimiento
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
          <div className="col-md-2">
            <label htmlFor="m-tipo" className="form-label small fw-semibold">
              Tipo
            </label>
            <select
              id="m-tipo"
              className="form-select form-select-sm"
              value={filtroTipo}
              onChange={(e) => {
                setFiltroTipo(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Todos</option>
              <option value="entrada">Entrada</option>
              <option value="salida">Salida</option>
              <option value="transferencia">Transferencia</option>
            </select>
          </div>

          <div className="col-md-3">
            <label htmlFor="m-alm" className="form-label small fw-semibold">
              Almacén
            </label>
            <select
              id="m-alm"
              className="form-select form-select-sm"
              value={filtroAlmacen}
              onChange={(e) => {
                setFiltroAlmacen(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Todos los almacenes</option>
              {almacenes.map((a) => (
                <option key={a.idalmacen} value={a.idalmacen}>
                  {a.nombre}
                </option>
              ))}
            </select>
          </div>

          <div className="col-md-2">
            <label htmlFor="m-desde" className="form-label small fw-semibold">
              Desde
            </label>
            <input
              id="m-desde"
              type="date"
              className="form-control form-control-sm"
              value={filtroDesde}
              onChange={(e) => setFiltroDesde(e.target.value)}
            />
          </div>

          <div className="col-md-2">
            <label htmlFor="m-hasta" className="form-label small fw-semibold">
              Hasta
            </label>
            <input
              id="m-hasta"
              type="date"
              className="form-control form-control-sm"
              value={filtroHasta}
              onChange={(e) => setFiltroHasta(e.target.value)}
            />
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
        claveFila="idmovimiento"
        cargando={cargando}
        error={errorCarga}
        mensajeVacio="No hay movimientos registrados con los filtros seleccionados."
        renderAcciones={(m) => (
          <div className="btn-group btn-group-sm">
            <button
              type="button"
              className="btn btn-outline-secondary"
              title="Ver detalle del movimiento"
              onClick={() => verDetalle(m)}
            >
              <i className="bi bi-eye" />
            </button>
            {puedeArchivos && (
              <Link
                to={`/archivos?ruta=evidencias/mov-${m.idmovimiento}`}
                className="btn btn-outline-secondary"
                title="Gestionar evidencias FTP"
              >
                <i className="bi bi-paperclip" />
              </Link>
            )}
          </div>
        )}
      />

      {total > 0 && (
        <div className="d-flex justify-content-between align-items-center mt-3 small">
          <span className="text-muted">
            Página {page} de {totalPaginas} ({total} movimientos)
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

      {/* Modal Nuevo Movimiento */}
      <Formulario
        abierto={modalNuevo}
        titulo="Registrar movimiento de inventario"
        onCerrar={() => setModalNuevo(false)}
        onSubmit={guardarMovimiento}
        enviando={enviando}
        textoGuardar="Registrar movimiento"
        error={errorForm}
        ancho="modal-lg"
      >
        <div className="row g-2 mb-2">
          <div className="col-md-4">
            <label htmlFor="nm-tipo" className="form-label small fw-semibold">
              Tipo de movimiento
            </label>
            <select
              id="nm-tipo"
              className="form-select form-select-sm"
              value={form.tipo}
              onChange={(e) => cambiarTipo(e.target.value)}
            >
              <option value="entrada">Entrada (compra / alta)</option>
              <option value="salida">Salida (venta / merma)</option>
              <option value="transferencia">Transferencia entre almacenes</option>
            </select>
          </div>

          {form.tipo !== 'entrada' && (
            <div className="col-md-4">
              <label htmlFor="nm-origen" className="form-label small fw-semibold">
                Almacén origen
              </label>
              <select
                id="nm-origen"
                className="form-select form-select-sm"
                value={form.idalmacenorigen}
                onChange={(e) => {
                  const idalmacenorigen = e.target.value;
                  const destinoAlterno = almacenesActivos.find(
                    (almacen) => String(almacen.idalmacen) !== idalmacenorigen
                  );
                  setForm({
                    ...form,
                    idalmacenorigen,
                    idalmacendestino:
                      form.tipo === 'transferencia' &&
                      idalmacenorigen === String(form.idalmacendestino)
                        ? String(destinoAlterno?.idalmacen || '')
                        : form.idalmacendestino,
                  });
                }}
                required
              >
                <option value="">Selecciona origen</option>
                {almacenesActivos.map((a) => (
                  <option
                    key={a.idalmacen}
                    value={a.idalmacen}
                    disabled={form.tipo === 'transferencia' && String(a.idalmacen) === String(form.idalmacendestino)}
                  >
                    {a.nombre}
                  </option>
                ))}
              </select>
            </div>
          )}

          {form.tipo !== 'salida' && (
            <div className="col-md-4">
              <label htmlFor="nm-destino" className="form-label small fw-semibold">
                Almacén destino
              </label>
              <select
                id="nm-destino"
                className="form-select form-select-sm"
                value={form.idalmacendestino}
                onChange={(e) => {
                  const idalmacendestino = e.target.value;
                  const origenAlterno = almacenesActivos.find(
                    (almacen) => String(almacen.idalmacen) !== idalmacendestino
                  );
                  setForm({
                    ...form,
                    idalmacendestino,
                    idalmacenorigen:
                      form.tipo === 'transferencia' &&
                      idalmacendestino === String(form.idalmacenorigen)
                        ? String(origenAlterno?.idalmacen || '')
                        : form.idalmacenorigen,
                  });
                }}
                required
              >
                <option value="">Selecciona destino</option>
                {almacenesActivos.map((a) => (
                  <option
                    key={a.idalmacen}
                    value={a.idalmacen}
                    disabled={form.tipo === 'transferencia' && String(a.idalmacen) === String(form.idalmacenorigen)}
                  >
                    {a.nombre}
                  </option>
                ))}
              </select>
            </div>
          )}

          {form.tipo === 'entrada' && (
            <div className="col-md-4">
              <label htmlFor="nm-prov" className="form-label small fw-semibold">
                Proveedor (opcional)
              </label>
              <select
                id="nm-prov"
                className="form-select form-select-sm"
                value={form.idproveedor}
                onChange={(e) => setForm({ ...form, idproveedor: e.target.value })}
              >
                <option value="">Sin proveedor</option>
                {proveedoresActivos.map((pr) => (
                  <option key={pr.idproveedor} value={pr.idproveedor}>
                    {pr.nombre}
                  </option>
                ))}
              </select>
            </div>
          )}
        </div>

        <div className="row g-2 mb-3 align-items-end">
          <div className={form.tipo === 'salida' ? 'col-md-8' : 'col-12'}>
            <label htmlFor="nm-motivo" className="form-label small fw-semibold">
              Motivo / referencia
            </label>
            <input
              id="nm-motivo"
              type="text"
              className="form-control form-control-sm"
              placeholder="Ej. Compra factura #402, Surtido semanal o Merma: producto dañado"
              value={form.motivo}
              onChange={(e) => setForm({ ...form, motivo: e.target.value })}
              minLength={esMerma || /^Ajuste\b/i.test(form.motivo) ? 3 : undefined}
              maxLength={255}
              required={esMerma || /^Ajuste\b/i.test(form.motivo)}
            />
            <div className="form-text small">En Merma o Ajuste, agrega al menos 3 caracteres después de la categoría (por ejemplo, “Merma: producto dañado”).</div>
          </div>

          {form.tipo === 'salida' && (
            <div className="col-md-4">
              <div className="form-check mb-1">
                <input
                  id="nm-merma"
                  type="checkbox"
                  className="form-check-input"
                  checked={esMerma}
                  onChange={(e) => alternarMerma(e.target.checked)}
                />
                <label htmlFor="nm-merma" className="form-check-label small">
                  Registrar como merma
                </label>
              </div>
            </div>
          )}
        </div>

        <div className="d-flex justify-content-between align-items-center mb-2">
          <span className="small fw-semibold">Productos del movimiento</span>
          <button
            type="button"
            className="btn btn-outline-secondary btn-sm"
            onClick={agregarLinea}
            disabled={form.detalles.length >= 100}
          >
            <i className="bi bi-plus-lg me-1" />
            Agregar línea
          </button>
        </div>

        <div className="table-responsive border rounded mb-2">
          <table className="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th>Producto</th>
                <th style={{ width: '130px' }}>Cantidad</th>
                <th className="text-end" style={{ width: '110px' }}>Costo unit.</th>
                <th className="text-end" style={{ width: '115px' }}>Subtotal</th>
                <th style={{ width: '42px' }} />
              </tr>
            </thead>
            <tbody>
              {form.detalles.map((linea, idx) => {
                const prod = mapaProductos.get(String(linea.idproducto));
                const costoUnit = prod ? Number(prod.costo || 0) : 0;
                const subtotal = costoUnit * Number(linea.cantidad || 0);
                const permiteDecimal = unidadPermiteDecimal(prod?.unidadmedida);

                return (
                  <tr key={idx}>
                    <td>
                      <select
                        aria-label={`Producto línea ${idx + 1}`}
                        className="form-select form-select-sm"
                        value={linea.idproducto}
                        onChange={(e) => actualizarLinea(idx, 'idproducto', e.target.value)}
                        required
                      >
                        <option value="">Selecciona producto</option>
                        {productos.map((p) => (
                          <option key={p.idproducto} value={p.idproducto}>
                            {p.nombre} ({p.unidadmedida || 'Unid.'}) — Stock total: {formatoCantidad(p.stocktotal)}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td>
                      <input
                        aria-label={`Cantidad línea ${idx + 1}`}
                        type="number"
                        step={permiteDecimal ? '0.001' : '1'}
                        min={permiteDecimal ? '0.001' : '1'}
                        max="999999999.999"
                        className="form-control form-control-sm text-end"
                        value={linea.cantidad}
                        onChange={(e) => actualizarLinea(idx, 'cantidad', e.target.value)}
                        required
                      />
                    </td>
                    <td className="text-end small">{formatoMoneda(costoUnit)}</td>
                    <td className="text-end small fw-semibold">{formatoMoneda(subtotal)}</td>
                    <td className="text-end">
                      <button
                        type="button"
                        className="btn btn-outline-danger btn-sm py-0 px-1"
                        title="Quitar línea"
                        disabled={form.detalles.length <= 1}
                        onClick={() => quitarLinea(idx)}
                      >
                        <i className="bi bi-x" />
                      </button>
                    </td>
                  </tr>
                );
              })}
            </tbody>
            <tfoot>
              <tr>
                <td colSpan="3" className="text-end small fw-semibold">
                  Importe total a costo vigente:
                </td>
                <td className="text-end fw-bold">{formatoMoneda(totalEstimado)}</td>
                <td />
              </tr>
            </tfoot>
          </table>
        </div>

        <p className="text-muted small mb-0">
          Los movimientos son definitivos: una vez registrados no se editan ni se borran; cualquier ajuste se realiza con un nuevo movimiento.
        </p>
      </Formulario>

      {/* Modal Detalle de Movimiento */}
      {modalDetalle && (
        <>
          <div className="modal-backdrop fade show" />
          <div
            className="modal fade show d-block"
            tabIndex="-1"
            role="dialog"
            aria-modal="true"
            onClick={(e) => {
              if (e.target === e.currentTarget) setModalDetalle(false);
            }}
          >
            <div className="modal-dialog modal-lg modal-dialog-centered">
              <div className="modal-content">
                <div className="modal-header py-2">
                  <h2 className="modal-title h6 fw-bold">
                    {detalleMov ? `Detalle del movimiento #${detalleMov.idmovimiento}` : 'Detalle del movimiento'}
                  </h2>
                  <button
                    type="button"
                    className="btn-close"
                    aria-label="Cerrar"
                    onClick={() => setModalDetalle(false)}
                  />
                </div>
                <div className="modal-body">
                  {cargandoDetalle || !detalleMov ? (
                    <div className="text-center text-muted small py-3">
                      Cargando detalle...
                    </div>
                  ) : (
                    <>
                      <div className="row g-2 small mb-3 border-bottom pb-2">
                        <div className="col-sm-4">
                          <span className="text-muted">Tipo:</span>{' '}
                          <BadgeTipo tipo={detalleMov.tipo} />
                        </div>
                        <div className="col-sm-4">
                          <span className="text-muted">Fecha:</span>{' '}
                          <strong>{detalleMov.fecha}</strong>
                        </div>
                        <div className="col-sm-4">
                          <span className="text-muted">Usuario:</span>{' '}
                          <strong>{detalleMov.usuario}</strong> ({detalleMov.username})
                        </div>
                        {detalleMov.almacenorigen && (
                          <div className="col-sm-6">
                            <span className="text-muted">Almacén origen:</span>{' '}
                            <strong>{detalleMov.almacenorigen}</strong>
                          </div>
                        )}
                        {detalleMov.almacendestino && (
                          <div className="col-sm-6">
                            <span className="text-muted">Almacén destino:</span>{' '}
                            <strong>{detalleMov.almacendestino}</strong>
                          </div>
                        )}
                        {detalleMov.proveedor && (
                          <div className="col-sm-6">
                            <span className="text-muted">Proveedor:</span>{' '}
                            <strong>{detalleMov.proveedor}</strong>
                          </div>
                        )}
                        <div className="col-12">
                          <span className="text-muted">Motivo:</span>{' '}
                          {detalleMov.motivo || 'Sin observaciones'}
                        </div>
                      </div>

                      <div className="table-responsive">
                        <table className="table table-sm table-bordered align-middle mb-0">
                          <thead>
                            <tr>
                              <th>Producto</th>
                              <th className="text-end">Cantidad</th>
                              <th className="text-end">Costo vigente</th>
                              <th className="text-end">Subtotal</th>
                            </tr>
                          </thead>
                          <tbody>
                            {detalleMov.detalles.map((d) => (
                              <tr key={d.idproducto}>
                                <td>
                                  <div className="fw-semibold">{d.producto}</div>
                                  <div className="small text-muted">
                                    {d.codigobarras || 'Sin código'}
                                    {d.unidadmedida ? ` · ${d.unidadmedida}` : ''}
                                  </div>
                                </td>
                                <td className="text-end">{formatoCantidad(d.cantidad)}</td>
                                <td className="text-end">{formatoMoneda(d.costo)}</td>
                                <td className="text-end fw-semibold">{formatoMoneda(d.subtotal)}</td>
                              </tr>
                            ))}
                          </tbody>
                          <tfoot>
                            <tr>
                              <th colSpan="3" className="text-end">Total del movimiento</th>
                              <th className="text-end">
                                {formatoMoneda(
                                  detalleMov.detalles.reduce(
                                    (acc, item) => acc + Number(item.subtotal || 0),
                                    0
                                  )
                                )}
                              </th>
                            </tr>
                          </tfoot>
                        </table>
                      </div>
                    </>
                  )}
                </div>
                <div className="modal-footer py-2 justify-content-between">
                  <div>
                    {detalleMov && puedeArchivos && (
                      <Link
                        to={`/archivos?ruta=evidencias/mov-${detalleMov.idmovimiento}`}
                        className="btn btn-outline-primary btn-sm"
                        onClick={() => setModalDetalle(false)}
                      >
                        <i className="bi bi-folder2-open me-1" />
                        Evidencias FTP
                      </Link>
                    )}
                  </div>
                  <button
                    type="button"
                    className="btn btn-secondary btn-sm"
                    onClick={() => setModalDetalle(false)}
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