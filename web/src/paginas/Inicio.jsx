import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../api';
import { useAuth } from '../auth';
import PortadaAmanecer from '../componentes/PortadaAmanecer';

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

  const tieneAccesos =
    puede('movimientos.crear') || puede('productos.ver') || puede('reportes.ver');

  return (
    <div>
      {/* Portada ilustrada con titular y saludo */}
      <PortadaAmanecer
        nombreUsuario={usuario?.nombre || usuario?.usuario}
        rol={usuario?.rol}
      />

      {/* Accesos principales visibles sin scroll debajo de la ilustración */}
      {tieneAccesos && (
        <div className="sisinv-barra-accesos mb-3">
          <span className="small fw-semibold text-muted">Accesos rápidos</span>
          <div className="d-flex flex-wrap gap-2">
            {puede('movimientos.crear') && (
              <Link to="/movimientos" className="btn btn-primary btn-sm">
                <i className="bi bi-arrow-left-right me-1" aria-hidden="true" />
                Movimientos
              </Link>
            )}
            {puede('productos.ver') && (
              <Link to="/productos" className="btn btn-outline-secondary btn-sm">
                <i className="bi bi-box-seam me-1" aria-hidden="true" />
                Productos
              </Link>
            )}
            {puede('reportes.ver') && (
              <Link to="/reportes" className="btn btn-outline-secondary btn-sm">
                <i className="bi bi-file-earmark-bar-graph me-1" aria-hidden="true" />
                Reportes
              </Link>
            )}
          </div>
        </div>
      )}

      {error && (
        <div className="alert alert-danger py-2 small" role="alert">
          {error}
        </div>
      )}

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
                <div className="fs-4 fw-bold sisinv-tabular">{kpis.productosactivos ?? 0}</div>
                <div className="small text-muted sisinv-tabular">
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
                <div className="fs-4 fw-bold sisinv-tabular">{formatoMoneda(kpis.valorcosto)}</div>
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
                <div className="fs-4 fw-bold text-success sisinv-tabular">
                  {formatoMoneda(kpis.valorprecio)}
                </div>
                <div className="small text-muted sisinv-tabular">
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
                  className={`fs-4 fw-bold sisinv-tabular ${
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
              <div className="sisinv-subfila p-2 d-flex justify-content-between align-items-center gap-2">
                <div>
                  <span className="sisinv-badge sisinv-badge-exito me-2">Entradas</span>
                  <strong className="sisinv-tabular">{resumenMes.entrada?.movimientos ?? 0}</strong>{' '}
                  mov.
                  <div className="text-muted sisinv-tabular mt-1">
                    {formatoCantidad(resumenMes.entrada?.unidades)} unidades ingresadas
                  </div>
                </div>
                <div className="fw-bold sisinv-tabular text-nowrap">
                  {formatoMoneda(resumenMes.entrada?.costo)}
                </div>
              </div>

              <div className="sisinv-subfila p-2 d-flex justify-content-between align-items-center gap-2">
                <div>
                  <span className="sisinv-badge sisinv-badge-peligro me-2">Salidas</span>
                  <strong className="sisinv-tabular">{resumenMes.salida?.movimientos ?? 0}</strong>{' '}
                  mov.
                  <div className="text-muted sisinv-tabular mt-1">
                    {formatoCantidad(resumenMes.salida?.unidades)} unidades retiradas
                  </div>
                </div>
                <div className="fw-bold sisinv-tabular text-nowrap">
                  {formatoMoneda(resumenMes.salida?.costo)}
                </div>
              </div>

              <div className="sisinv-subfila p-2 d-flex justify-content-between align-items-center gap-2">
                <div>
                  <span className="sisinv-badge sisinv-badge-aviso me-2">Transferencias</span>
                  <strong className="sisinv-tabular">
                    {resumenMes.transferencia?.movimientos ?? 0}
                  </strong>{' '}
                  mov.
                  <div className="text-muted sisinv-tabular mt-1">
                    {formatoCantidad(resumenMes.transferencia?.unidades)} unidades reubicadas
                  </div>
                </div>
                <div className="fw-bold sisinv-tabular text-nowrap">
                  {formatoMoneda(resumenMes.transferencia?.costo)}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div className="col-lg-8">
          <div className="sisinv-card p-3 h-100">
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <h2 className="h6 fw-bold mb-0">Existencias y valorización por almacén</h2>
              {puede('reportes.ver') && (
                <Link to="/reportes" className="small text-decoration-none fw-medium">
                  Exportar reporte &rarr;
                </Link>
              )}
            </div>

            <div className="table-responsive">
              <table className="table table-sm table-hover align-middle mb-0 small">
                <thead>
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
                        <div className="fw-semibold d-flex flex-wrap align-items-center gap-2">
                          <span>{a.nombre}</span>
                          {a.activo !== 1 && (
                            <span className="sisinv-badge sisinv-badge-neutro">Inactivo</span>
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
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <h2 className="h6 fw-bold mb-0">Alertas de stock bajo mínimo</h2>
              {puede('reportes.ver') && (
                <Link to="/reportes" className="small text-decoration-none fw-medium">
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
                <table className="table table-sm table-hover align-middle mb-0 small">
                  <thead>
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
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <h2 className="h6 fw-bold mb-0">Últimos movimientos</h2>
              {puede('movimientos.ver') && (
                <Link to="/movimientos" className="small text-decoration-none fw-medium">
                  Ir a movimientos &rarr;
                </Link>
              )}
            </div>

            <div className="table-responsive">
              <table className="table table-sm table-hover align-middle mb-0 small">
                <thead>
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
                          <span className="sisinv-badge sisinv-badge-exito">Entrada</span>
                        ) : m.tipo === 'salida' ? (
                          <span className="sisinv-badge sisinv-badge-peligro">Salida</span>
                        ) : (
                          <span className="sisinv-badge sisinv-badge-aviso">Transfer.</span>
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
              <div className="d-flex flex-column gap-2 small">
                {topProductos.map((tp) => (
                  <div
                    key={tp.idproducto}
                    className="d-flex justify-content-between align-items-center gap-2 border-bottom pb-2"
                  >
                    <span>
                      <strong>{tp.producto}</strong>{' '}
                      <span className="text-muted">({tp.movimientos} mov.)</span>
                    </span>
                    <span className="fw-semibold sisinv-tabular text-nowrap">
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
        <div className="d-flex flex-wrap gap-2 mt-2">
          {listaPermisos.map((clave) => (
            <span key={clave} className="sisinv-badge sisinv-badge-neutro">
              <code>{clave}</code>
            </span>
          ))}
        </div>
      </details>
    </div>
  );
}
