import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../api';
import { useAuth } from '../auth';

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

export default function Inicio() {
  const { usuario, permisos, puede } = useAuth();
  const [datos, setDatos] = useState(null);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

  const listaPermisos = Array.isArray(permisos)
    ? permisos
    : Array.isArray(usuario?.permisos)
    ? usuario.permisos
    : [];

  const cargarDashboard = useCallback(async () => {
    setCargando(true);
    setError('');
    try {
      const res = await api.get('/dashboard');
      setDatos(res);
    } catch (err) {
      setError(err.message);
    } finally {
      setCargando(false);
    }
  }, []);

  useEffect(() => {
    cargarDashboard();
  }, [cargarDashboard]);

  const kpis = datos?.kpis || {};
  const resumenMes = datos?.resumenmes || {};
  const porAlmacen = datos?.poralmacen || [];
  const alertas = datos?.alertas || [];
  const ultimos = datos?.ultimosmovimientos || [];
  const topProductos = datos?.topproductos || [];

  return (
    <div>
      {/* Encabezado y accesos rápidos */}
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 className="h4 fw-bold mb-1">Panel general de inventario</h1>
          <p className="text-muted small mb-0">
            Bienvenido, <strong>{usuario?.nombre || usuario?.usuario}</strong> · Rol:{' '}
            <span className="badge text-bg-dark">{usuario?.rol}</span>
          </p>
        </div>

        <div className="d-flex flex-wrap gap-2">
          {puede('movimientos.crear') && (
            <Link to="/movimientos" className="btn btn-primary btn-sm">
              <i className="bi bi-arrow-left-right me-1" />
              Movimientos
            </Link>
          )}
          {puede('productos.ver') && (
            <Link to="/productos" className="btn btn-outline-secondary btn-sm">
              <i className="bi bi-box-seam me-1" />
              Productos
            </Link>
          )}
          {puede('reportes.ver') && (
            <Link to="/reportes" className="btn btn-outline-secondary btn-sm">
              <i className="bi bi-file-earmark-bar-graph me-1" />
              Reportes
            </Link>
          )}
        </div>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}

      {/* Tarjetas KPI */}
      <div className="row g-3 mb-3">
        <div className="col-sm-6 col-xl-3">
          <div className="sisinv-card p-3 h-100">
            <div className="small text-muted mb-1">Productos activos</div>
            {cargando ? (
              <div className="placeholder-glow">
                <span className="placeholder col-5" />
              </div>
            ) : (
              <>
                <div className="fs-4 fw-bold">{kpis.productosactivos ?? 0}</div>
                <div className="small text-muted">
                  {formatoCantidad(kpis.totalunidades)} unidades en almacenes activos
                </div>
              </>
            )}
          </div>
        </div>

        <div className="col-sm-6 col-xl-3">
          <div className="sisinv-card p-3 h-100">
            <div className="small text-muted mb-1">Valor inventario (costo)</div>
            {cargando ? (
              <div className="placeholder-glow">
                <span className="placeholder col-7" />
              </div>
            ) : (
              <>
                <div className="fs-4 fw-bold">{formatoMoneda(kpis.valorcosto)}</div>
                <div className="small text-muted">Capital invertido en existencias</div>
              </>
            )}
          </div>
        </div>

        <div className="col-sm-6 col-xl-3">
          <div className="sisinv-card p-3 h-100">
            <div className="small text-muted mb-1">Valor potencial (venta)</div>
            {cargando ? (
              <div className="placeholder-glow">
                <span className="placeholder col-7" />
              </div>
            ) : (
              <>
                <div className="fs-4 fw-bold text-success">{formatoMoneda(kpis.valorprecio)}</div>
                <div className="small text-muted">
                  Margen est.: {formatoMoneda(kpis.utilidadpotencial)}
                </div>
              </>
            )}
          </div>
        </div>

        <div className="col-sm-6 col-xl-3">
          <div className="sisinv-card p-3 h-100">
            <div className="small text-muted mb-1">Alertas bajo mínimo</div>
            {cargando ? (
              <div className="placeholder-glow">
                <span className="placeholder col-4" />
              </div>
            ) : (
              <>
                <div
                  className={`fs-4 fw-bold ${
                    (kpis.alertasbajostock || 0) > 0 ? 'text-danger' : 'text-success'
                  }`}
                >
                  {kpis.alertasbajostock ?? 0}
                </div>
                <div className="small text-muted">
                  {(kpis.alertasbajostock || 0) > 0
                    ? 'Requieren reabastecimiento'
                    : 'Todos los niveles en orden'}
                </div>
              </>
            )}
          </div>
        </div>
      </div>

      {/* Resumen operativo del mes + Inventario por almacén */}
      <div className="row g-3 mb-3">
        <div className="col-lg-4">
          <div className="sisinv-card p-3 h-100">
            <h2 className="h6 fw-bold mb-3">Actividad del mes en curso</h2>

            <div className="d-flex flex-column gap-2 small">
              <div className="border rounded p-2 d-flex justify-content-between align-items-center">
                <div>
                  <span className="badge text-bg-success me-2">Entradas</span>
                  <strong>{resumenMes.entrada?.movimientos ?? 0}</strong> mov.
                  <div className="text-muted">
                    {formatoCantidad(resumenMes.entrada?.unidades)} unidades ingresadas
                  </div>
                </div>
                <div className="fw-bold">{formatoMoneda(resumenMes.entrada?.costo)}</div>
              </div>

              <div className="border rounded p-2 d-flex justify-content-between align-items-center">
                <div>
                  <span className="badge text-bg-danger me-2">Salidas</span>
                  <strong>{resumenMes.salida?.movimientos ?? 0}</strong> mov.
                  <div className="text-muted">
                    {formatoCantidad(resumenMes.salida?.unidades)} unidades retiradas
                  </div>
                </div>
                <div className="fw-bold">{formatoMoneda(resumenMes.salida?.costo)}</div>
              </div>

              <div className="border rounded p-2 d-flex justify-content-between align-items-center">
                <div>
                  <span className="badge text-bg-warning me-2">Transferencias</span>
                  <strong>{resumenMes.transferencia?.movimientos ?? 0}</strong> mov.
                  <div className="text-muted">
                    {formatoCantidad(resumenMes.transferencia?.unidades)} unidades reubicadas
                  </div>
                </div>
                <div className="fw-bold">{formatoMoneda(resumenMes.transferencia?.costo)}</div>
              </div>
            </div>
          </div>
        </div>

        <div className="col-lg-8">
          <div className="sisinv-card p-3 h-100">
            <div className="d-flex justify-content-between align-items-center mb-2">
              <h2 className="h6 fw-bold mb-0">Existencias y valorización por almacén</h2>
              {puede('reportes.ver') && (
                <Link to="/reportes" className="small text-decoration-none">
                  Exportar reporte &rarr;
                </Link>
              )}
            </div>

            <div className="table-responsive">
              <table className="table table-sm align-middle mb-0 small">
                <thead className="table-light">
                  <tr>
                    <th>Almacén</th>
                    <th className="text-end">Artículos</th>
                    <th className="text-end">Unidades</th>
                    <th className="text-end">Valor costo</th>
                    <th className="text-end">Valor venta</th>
                  </tr>
                </thead>
                <tbody>
                  {porAlmacen.map((a) => (
                    <tr key={a.idalmacen}>
                      <td>
                        <div className="fw-semibold">
                          {a.nombre}{' '}
                          {a.activo !== 1 && (
                            <span className="badge text-bg-secondary">Inactivo</span>
                          )}
                        </div>
                        {a.ubicacion && <div className="text-muted">{a.ubicacion}</div>}
                      </td>
                      <td className="text-end">{a.productosconstock}</td>
                      <td className="text-end">{formatoCantidad(a.totalunidades)}</td>
                      <td className="text-end">{formatoMoneda(a.valorcosto)}</td>
                      <td className="text-end fw-semibold">{formatoMoneda(a.valorprecio)}</td>
                    </tr>
                  ))}
                  {!cargando && porAlmacen.length === 0 && (
                    <tr>
                      <td colSpan="5" className="text-center text-muted py-3">
                        Sin almacenes registrados.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      {/* Alertas de stock bajo + Últimos movimientos y Top rotación */}
      <div className="row g-3 mb-3">
        <div className="col-lg-6">
          <div className="sisinv-card p-3 h-100">
            <div className="d-flex justify-content-between align-items-center mb-2">
              <h2 className="h6 fw-bold mb-0">Alertas de stock bajo mínimo</h2>
              {puede('reportes.ver') && (
                <Link to="/reportes" className="small text-decoration-none">
                  Ver reporte completo &rarr;
                </Link>
              )}
            </div>

            {alertas.length === 0 ? (
              <p className="text-muted small mb-0 py-3">
                No hay artículos por debajo de su nivel mínimo en este momento.
              </p>
            ) : (
              <div className="table-responsive">
                <table className="table table-sm align-middle mb-0 small">
                  <thead className="table-light">
                    <tr>
                      <th>Producto</th>
                      <th>Almacén</th>
                      <th className="text-end">Actual</th>
                      <th className="text-end">Mínimo</th>
                    </tr>
                  </thead>
                  <tbody>
                    {alertas.map((al) => (
                      <tr key={`${al.idproducto}_${al.idalmacen}`}>
                        <td>
                          <div className="fw-semibold">{al.producto}</div>
                          <div className="text-muted">{al.unidadmedida || 'Unid.'}</div>
                        </td>
                        <td>{al.almacen}</td>
                        <td className="text-end text-danger fw-bold">
                          {formatoCantidad(al.cantidad)}
                        </td>
                        <td className="text-end">{formatoCantidad(al.stockminimo)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </div>

        <div className="col-lg-6">
          <div className="sisinv-card p-3 mb-3">
            <div className="d-flex justify-content-between align-items-center mb-2">
              <h2 className="h6 fw-bold mb-0">Últimos movimientos</h2>
              {puede('movimientos.ver') && (
                <Link to="/movimientos" className="small text-decoration-none">
                  Ir a movimientos &rarr;
                </Link>
              )}
            </div>

            <div className="table-responsive">
              <table className="table table-sm align-middle mb-0 small">
                <thead className="table-light">
                  <tr>
                    <th>Folio</th>
                    <th>Tipo</th>
                    <th>Ruta</th>
                    <th className="text-end">Unid.</th>
                    <th className="text-end">Importe</th>
                  </tr>
                </thead>
                <tbody>
                  {ultimos.map((m) => (
                    <tr key={m.idmovimiento}>
                      <td className="fw-semibold">#{m.idmovimiento}</td>
                      <td>
                        {m.tipo === 'entrada' ? (
                          <span className="badge text-bg-success">Entrada</span>
                        ) : m.tipo === 'salida' ? (
                          <span className="badge text-bg-danger">Salida</span>
                        ) : (
                          <span className="badge text-bg-warning">Transfer.</span>
                        )}
                      </td>
                      <td>
                        {m.tipo === 'entrada'
                          ? m.almacendestino
                          : m.tipo === 'salida'
                          ? m.almacenorigen
                          : `${m.almacenorigen} → ${m.almacendestino}`}
                      </td>
                      <td className="text-end">{formatoCantidad(m.totalunidades)}</td>
                      <td className="text-end">{formatoMoneda(m.totalcosto)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          <div className="sisinv-card p-3">
            <h2 className="h6 fw-bold mb-2">Mayor rotación (últimos 30 días)</h2>
            {topProductos.length === 0 ? (
              <p className="text-muted small mb-0">Sin movimientos en los últimos 30 días.</p>
            ) : (
              <div className="d-flex flex-column gap-1 small">
                {topProductos.map((tp) => (
                  <div
                    key={tp.idproducto}
                    className="d-flex justify-content-between align-items-center border-bottom pb-1"
                  >
                    <span>
                      <strong>{tp.producto}</strong>{' '}
                      <span className="text-muted">({tp.movimientos} mov.)</span>
                    </span>
                    <span className="fw-semibold">
                      {formatoCantidad(tp.unidadesmovidas)} {tp.unidadmedida || 'unid.'}
                    </span>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Permisos activos colapsables */}
      <details className="sisinv-card p-3 small">
        <summary className="fw-semibold" style={{ cursor: 'pointer' }}>
          Permisos activos de la sesión ({listaPermisos.length})
        </summary>
        <div className="d-flex flex-wrap gap-1 mt-2">
          {listaPermisos.map((clave) => (
            <span key={clave} className="badge text-bg-light border text-dark">
              <code>{clave}</code>
            </span>
          ))}
        </div>
      </details>
    </div>
  );
}