import { useCallback, useEffect, useState } from 'react';
import { api } from '../api';
import EncabezadoVista from '../componentes/EncabezadoVista';
import Tabla from '../componentes/Tabla';

const API_BASE = import.meta.env.VITE_API_URL || '/api';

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

export default function Reportes() {
  const [tipoReporte, setTipoReporte] = useState('existencias');

  const [almacenes, setAlmacenes] = useState([]);
  const [categorias, setCategorias] = useState([]);

  // Filtros
  const [idAlmacen, setIdAlmacen] = useState('');
  const [idCategoria, setIdCategoria] = useState('');
  const [tipoMov, setTipoMov] = useState('');
  const [desde, setDesde] = useState('');
  const [hasta, setHasta] = useState('');
  const [soloBajo, setSoloBajo] = useState(false);

  // Resultados
  const [filas, setFilas] = useState([]);
  const [totales, setTotales] = useState({});
  const [cargando, setCargando] = useState(true);
  const [errorCarga, setErrorCarga] = useState('');

  const cargarCatalogos = useCallback(async () => {
    try {
      const [alms, cats] = await Promise.all([
        api.get('/almacenes').catch(() => []),
        api.get('/categorias').catch(() => []),
      ]);
      setAlmacenes(Array.isArray(alms) ? alms : []);
      setCategorias(Array.isArray(cats) ? cats : []);
    } catch {
      // Los selectores quedan con la opción "Todos" si el rol no tiene catalogos.ver
    }
  }, []);

  const construirParams = useCallback(() => {
    const params = new URLSearchParams();
    params.set('tipo', tipoReporte);
    if (idAlmacen !== '') params.set('idalmacen', idAlmacen);

    if (tipoReporte === 'movimientos') {
      if (tipoMov !== '') params.set('tipomov', tipoMov);
      if (desde !== '') params.set('desde', desde);
      if (hasta !== '') params.set('hasta', hasta);
    } else {
      if (idCategoria !== '') params.set('idcategoria', idCategoria);
      if (tipoReporte === 'existencias' && soloBajo) {
        params.set('solobajo', '1');
      }
    }

    return params;
  }, [tipoReporte, idAlmacen, idCategoria, tipoMov, desde, hasta, soloBajo]);

  const consultarReporte = useCallback(async () => {
    setCargando(true);
    setErrorCarga('');
    try {
      const params = construirParams();
      const res = await api.get(`/reportes/datos?${params.toString()}`);
      setFilas(res.filas || []);
      setTotales(res.totales || {});
    } catch (err) {
      setErrorCarga(err.message);
      setFilas([]);
      setTotales({});
    } finally {
      setCargando(false);
    }
  }, [construirParams]);

  useEffect(() => {
    cargarCatalogos();
  }, [cargarCatalogos]);

  useEffect(() => {
    consultarReporte();
  }, [consultarReporte]);

  const exportarArchivo = (formato) => {
    const params = construirParams();
    params.set('formato', formato);
    window.open(`${API_BASE}/reportes/exportar?${params.toString()}`, '_blank', 'noopener');
  };

  const limpiarFiltros = () => {
    setIdAlmacen('');
    setIdCategoria('');
    setTipoMov('');
    setDesde('');
    setHasta('');
    setSoloBajo(false);
  };

  const colExistencias = [
    {
      campo: 'producto',
      titulo: 'Producto',
      render: (f) => (
        <div>
          <div className="fw-semibold">{f.producto}</div>
          <div className="small text-muted">
            {f.codigobarras || 'Sin código'} · {f.categoria}
          </div>
        </div>
      ),
    },
    { campo: 'almacen', titulo: 'Almacén' },
    {
      campo: 'cantidad',
      titulo: 'Existencia',
      clase: 'text-end',
      render: (f) => (
        <span className={f.esbajo ? 'text-danger fw-bold' : 'fw-semibold'}>
          {formatoCantidad(f.cantidad)} {f.unidadmedida || ''}
        </span>
      ),
    },
    {
      campo: 'stockminimo',
      titulo: 'Mínimo',
      clase: 'text-end',
      render: (f) => formatoCantidad(f.stockminimo),
    },
    {
      campo: 'estado',
      titulo: 'Estado',
      render: (f) =>
        f.esbajo ? (
          <span className="sisinv-badge sisinv-badge-aviso">Bajo mínimo</span>
        ) : (
          <span className="sisinv-badge sisinv-badge-exito">Normal</span>
        ),
    },
    {
      campo: 'valorcosto',
      titulo: 'Valor costo',
      clase: 'text-end',
      render: (f) => formatoMoneda(f.valorcosto),
    },
    {
      campo: 'valorventa',
      titulo: 'Valor venta',
      clase: 'text-end',
      render: (f) => formatoMoneda(f.valorventa),
    },
  ];

  const colMovimientos = [
    {
      campo: 'idmovimiento',
      titulo: 'Folio',
      render: (f) => <span className="fw-semibold">#{f.idmovimiento}</span>,
    },
    {
      campo: 'fecha',
      titulo: 'Fecha',
      render: (f) => <span className="small">{f.fecha}</span>,
    },
    {
      campo: 'tipo',
      titulo: 'Tipo',
      render: (f) =>
        f.tipo === 'entrada' ? (
          <span className="sisinv-badge sisinv-badge-exito">Entrada</span>
        ) : f.tipo === 'salida' ? (
          <span className="sisinv-badge sisinv-badge-peligro">Salida</span>
        ) : (
          <span className="sisinv-badge sisinv-badge-aviso">Transferencia</span>
        ),
    },
    {
      campo: 'ruta',
      titulo: 'Origen / Destino',
      render: (f) =>
        f.tipo === 'entrada'
          ? `Destino: ${f.almacendestino}`
          : f.tipo === 'salida'
          ? `Origen: ${f.almacenorigen}`
          : `${f.almacenorigen} → ${f.almacendestino}`,
    },
    {
      campo: 'motivo',
      titulo: 'Motivo',
      render: (f) => f.motivo || <span className="text-muted">—</span>,
    },
    {
      campo: 'totalunidades',
      titulo: 'Unidades',
      clase: 'text-end',
      render: (f) => formatoCantidad(f.totalunidades),
    },
    {
      campo: 'totalcosto',
      titulo: 'Importe costo',
      clase: 'text-end',
      render: (f) => formatoMoneda(f.totalcosto),
    },
    { campo: 'username', titulo: 'Usuario' },
  ];

  const colBajoStock = [
    {
      campo: 'producto',
      titulo: 'Producto',
      render: (f) => (
        <div>
          <div className="fw-semibold">{f.producto}</div>
          <div className="small text-muted">
            {f.categoria} · Prov: {f.proveedor || 'Sin asignar'}
          </div>
        </div>
      ),
    },
    { campo: 'almacen', titulo: 'Almacén' },
    {
      campo: 'cantidad',
      titulo: 'Actual',
      clase: 'text-end',
      render: (f) => <span className="text-danger fw-bold">{formatoCantidad(f.cantidad)}</span>,
    },
    {
      campo: 'stockminimo',
      titulo: 'Mínimo',
      clase: 'text-end',
      render: (f) => formatoCantidad(f.stockminimo),
    },
    {
      campo: 'sugerido',
      titulo: 'Sugerido pedir',
      clase: 'text-end',
      render: (f) => (
        <span className="fw-semibold">
          {formatoCantidad(f.sugerido)} {f.unidadmedida || ''}
        </span>
      ),
    },
    {
      campo: 'inversion',
      titulo: 'Inversión est.',
      clase: 'text-end',
      render: (f) => formatoMoneda(f.inversion),
    },
  ];

  const columnasActivas =
    tipoReporte === 'movimientos'
      ? colMovimientos
      : tipoReporte === 'bajostock'
      ? colBajoStock
      : colExistencias;

  const claveActiva = tipoReporte === 'movimientos' ? 'idmovimiento' : 'clave';

  return (
    <div>
      <EncabezadoVista
        titulo="Reportes y exportación"
        descripcion="Consulta previa y descarga en formato PDF (Dompdf) o Excel .xlsx (PhpSpreadsheet)"
        acciones={
          <>
            <button
              type="button"
              className="btn btn-danger btn-sm"
              disabled={cargando}
              onClick={() => exportarArchivo('pdf')}
            >
              <i className="bi bi-file-earmark-pdf me-1" aria-hidden="true" />
              Exportar PDF
            </button>
            <button
              type="button"
              className="btn btn-success btn-sm"
              disabled={cargando}
              onClick={() => exportarArchivo('xlsx')}
            >
              <i className="bi bi-file-earmark-excel me-1" aria-hidden="true" />
              Exportar Excel
            </button>
          </>
        }
      />

      {/* Selector de tipo de reporte */}
      <ul className="nav nav-tabs mb-3">
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${tipoReporte === 'existencias' ? 'active fw-semibold' : ''}`}
            onClick={() => setTipoReporte('existencias')}
          >
            Inventario valorizado
          </button>
        </li>
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${tipoReporte === 'movimientos' ? 'active fw-semibold' : ''}`}
            onClick={() => setTipoReporte('movimientos')}
          >
            Movimientos por período
          </button>
        </li>
        <li className="nav-item">
          <button
            type="button"
            className={`nav-link ${tipoReporte === 'bajostock' ? 'active fw-semibold' : ''}`}
            onClick={() => setTipoReporte('bajostock')}
          >
            Alertas de reabastecimiento
          </button>
        </li>
      </ul>

      {/* Filtros */}
      <div className="sisinv-card p-3 mb-3">
        <div className="row g-2 align-items-end">
          <div className="col-md-3">
            <label htmlFor="r-alm" className="form-label small fw-semibold">
              Almacén
            </label>
            <select
              id="r-alm"
              className="form-select form-select-sm"
              value={idAlmacen}
              onChange={(e) => setIdAlmacen(e.target.value)}
            >
              <option value="">Todos los almacenes</option>
              {almacenes.map((a) => (
                <option key={a.idalmacen} value={a.idalmacen}>
                  {a.nombre}
                </option>
              ))}
            </select>
          </div>

          {tipoReporte === 'movimientos' ? (
            <>
              <div className="col-md-3">
                <label htmlFor="r-tmov" className="form-label small fw-semibold">
                  Tipo de movimiento
                </label>
                <select
                  id="r-tmov"
                  className="form-select form-select-sm"
                  value={tipoMov}
                  onChange={(e) => setTipoMov(e.target.value)}
                >
                  <option value="">Todos</option>
                  <option value="entrada">Entradas</option>
                  <option value="salida">Salidas</option>
                  <option value="transferencia">Transferencias</option>
                </select>
              </div>
              <div className="col-md-2">
                <label htmlFor="r-desde" className="form-label small fw-semibold">
                  Desde
                </label>
                <input
                  id="r-desde"
                  type="date"
                  className="form-control form-control-sm"
                  value={desde}
                  onChange={(e) => setDesde(e.target.value)}
                />
              </div>
              <div className="col-md-2">
                <label htmlFor="r-hasta" className="form-label small fw-semibold">
                  Hasta
                </label>
                <input
                  id="r-hasta"
                  type="date"
                  className="form-control form-control-sm"
                  value={hasta}
                  onChange={(e) => setHasta(e.target.value)}
                />
              </div>
            </>
          ) : (
            <>
              <div className="col-md-3">
                <label htmlFor="r-cat" className="form-label small fw-semibold">
                  Categoría
                </label>
                <select
                  id="r-cat"
                  className="form-select form-select-sm"
                  value={idCategoria}
                  onChange={(e) => setIdCategoria(e.target.value)}
                >
                  <option value="">Todas las categorías</option>
                  {categorias.map((c) => (
                    <option key={c.idcategoria} value={c.idcategoria}>
                      {c.nombre}
                    </option>
                  ))}
                </select>
              </div>

              {tipoReporte === 'existencias' && (
                <div className="col-md-4">
                  <div className="form-check mb-1">
                    <input
                      id="r-bajo"
                      type="checkbox"
                      className="form-check-input"
                      checked={soloBajo}
                      onChange={(e) => setSoloBajo(e.target.checked)}
                    />
                    <label htmlFor="r-bajo" className="form-check-label small">
                      Mostrar solo artículos bajo stock mínimo
                    </label>
                  </div>
                </div>
              )}
            </>
          )}

          <div className="col-md-2 d-flex gap-2 ms-auto">
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm w-100"
              onClick={limpiarFiltros}
            >
              Limpiar
            </button>
          </div>
        </div>
      </div>

      {/* Tarjetas de totales */}
      <div className="row g-2 mb-3 small">
        <div className="col-sm-4">
          <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
            <span className="text-muted">Registros incluidos:</span>
            <strong className="sisinv-tabular">{totales.registros ?? 0}</strong>
          </div>
        </div>

        {tipoReporte === 'existencias' && (
          <>
            <div className="col-sm-4">
              <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <span className="text-muted">Valor total costo:</span>
                <strong className="sisinv-tabular">{formatoMoneda(totales.valorcosto)}</strong>
              </div>
            </div>
            <div className="col-sm-4">
              <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <span className="text-muted">Valor total venta:</span>
                <strong className="text-success sisinv-tabular">{formatoMoneda(totales.valorventa)}</strong>
              </div>
            </div>
          </>
        )}

        {tipoReporte === 'movimientos' && (
          <>
            <div className="col-sm-4">
              <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <span className="text-muted">Unidades movilizadas:</span>
                <strong className="sisinv-tabular">{formatoCantidad(totales.unidades)}</strong>
              </div>
            </div>
            <div className="col-sm-4">
              <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <span className="text-muted">Importe total a costo:</span>
                <strong className="sisinv-tabular">{formatoMoneda(totales.valorcosto)}</strong>
              </div>
            </div>
          </>
        )}

        {tipoReporte === 'bajostock' && (
          <>
            <div className="col-sm-4">
              <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <span className="text-muted">Unidades sugeridas pedir:</span>
                <strong className="sisinv-tabular">{formatoCantidad(totales.sugerido)}</strong>
              </div>
            </div>
            <div className="col-sm-4">
              <div className="sisinv-card p-2 px-3 d-flex justify-content-between align-items-center gap-2">
                <span className="text-muted">Inversión estimada:</span>
                <strong className="sisinv-tabular" style={{ color: 'var(--sisinv-acento)' }}>
                  {formatoMoneda(totales.inversion)}
                </strong>
              </div>
            </div>
          </>
        )}
      </div>

      {/* Tabla de vista previa */}
      <Tabla
        columnas={columnasActivas}
        filas={filas}
        claveFila={claveActiva}
        cargando={cargando}
        error={errorCarga}
        mensajeVacio="No hay datos disponibles para los filtros seleccionados."
      />
    </div>
  );
}