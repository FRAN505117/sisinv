import { useCallback, useEffect, useState } from 'react';
import { api } from '../api';
import { useAuth } from '../auth';

export default function Preferencias() {
  const { preferencias } = useAuth();

  const [almacenes, setAlmacenes] = useState([]);
  const [cookiesInfo, setCookiesInfo] = useState([]);
  const [cookieNavegador, setCookieNavegador] = useState('');

  const [form, setForm] = useState({
    tema: preferencias?.tema || 'claro',
    filaspagina: Number(preferencias?.filaspagina || 10),
    ultimoalmacen: String(preferencias?.ultimoalmacen || ''),
    compacto: Number(preferencias?.compacto || 0),
  });

  const [cargando, setCargando] = useState(true);
  const [guardando, setGuardando] = useState(false);
  const [mensaje, setMensaje] = useState('');
  const [error, setError] = useState('');

  const aplicarVisual = useCallback((prefs) => {
    document.documentElement.setAttribute(
      'data-bs-theme',
      prefs.tema === 'oscuro' ? 'dark' : 'light'
    );
    setCookieNavegador(document.cookie || '(Sin cookies visibles en document.cookie)');
    window.dispatchEvent(new CustomEvent('sisinv:preferencias', { detail: prefs }));
  }, []);

  const cargarDatos = useCallback(async () => {
    setCargando(true);
    setError('');
    try {
      const [resPrefs, resAlms] = await Promise.all([
        api.get('/preferencias'),
        api.get('/almacenes').catch(() => []),
      ]);

      const prefs = resPrefs.preferencias || {};
      setForm({
        tema: prefs.tema || 'claro',
        filaspagina: Number(prefs.filaspagina || 10),
        ultimoalmacen: String(prefs.ultimoalmacen || ''),
        compacto: Number(prefs.compacto || 0),
      });
      setCookiesInfo(resPrefs.cookies || []);
      setAlmacenes(Array.isArray(resAlms) ? resAlms : []);
      aplicarVisual(prefs);
    } catch (err) {
      setError(err.message);
    } finally {
      setCargando(false);
    }
  }, [aplicarVisual]);

  useEffect(() => {
    cargarDatos();
  }, [cargarDatos]);

  const guardarPreferencias = async (e) => {
    e.preventDefault();
    setGuardando(true);
    setError('');
    setMensaje('');
    try {
      const res = await api.post('/preferencias', form);
      setCookiesInfo(res.cookies || []);
      aplicarVisual(res.preferencias);
      setMensaje(res.mensaje);
    } catch (err) {
      setError(err.message);
    } finally {
      setGuardando(false);
    }
  };

  const restablecerPreferencias = async () => {
    if (!window.confirm('¿Eliminar las cookies de preferencias y volver a los valores por defecto?')) {
      return;
    }
    setGuardando(true);
    setError('');
    setMensaje('');
    try {
      const res = await api.del('/preferencias');
      const prefs = res.preferencias;
      setForm({
        tema: prefs.tema,
        filaspagina: Number(prefs.filaspagina),
        ultimoalmacen: String(prefs.ultimoalmacen || ''),
        compacto: Number(prefs.compacto || 0),
      });
      setCookiesInfo(res.cookies || []);
      aplicarVisual(prefs);
      setMensaje(res.mensaje);
    } catch (err) {
      setError(err.message);
    } finally {
      setGuardando(false);
    }
  };

  return (
    <div>
      <div className="mb-3">
        <h1 className="h4 fw-bold mb-1">Preferencias y gestión de cookies</h1>
        <p className="text-muted small mb-0">
          Personalización persistente mediante cookies HTTP emitidas por el servidor PHP (vigencia de 30 días)
        </p>
      </div>

      {mensaje && (
        <div className="alert alert-success py-2 small d-flex justify-content-between align-items-center">
          <span>{mensaje}</span>
          <button type="button" className="btn-close btn-sm" onClick={() => setMensaje('')} />
        </div>
      )}

      {error && (
        <div className="alert alert-danger py-2 small">{error}</div>
      )}

      <div className="row g-3">
        <div className="col-lg-5">
          <form onSubmit={guardarPreferencias} className="sisinv-card p-3 h-100">
            <h2 className="h6 fw-bold mb-3">Configuración personal</h2>

            <div className="mb-3">
              <label htmlFor="pref-tema" className="form-label small fw-semibold">
                Esquema de color (<code>sisinv_tema</code>)
              </label>
              <select
                id="pref-tema"
                className="form-select form-select-sm"
                value={form.tema}
                disabled={cargando || guardando}
                onChange={(e) => setForm({ ...form, tema: e.target.value })}
              >
                <option value="claro">Tema claro</option>
                <option value="oscuro">Tema oscuro</option>
              </select>
            </div>

            <div className="mb-3">
              <label htmlFor="pref-filas" className="form-label small fw-semibold">
                Filas por página en tablas (<code>sisinv_filaspagina</code>)
              </label>
              <select
                id="pref-filas"
                className="form-select form-select-sm"
                value={form.filaspagina}
                disabled={cargando || guardando}
                onChange={(e) => setForm({ ...form, filaspagina: Number(e.target.value) })}
              >
                <option value={5}>5 registros</option>
                <option value={10}>10 registros</option>
                <option value={20}>20 registros</option>
                <option value={50}>50 registros</option>
              </select>
            </div>

            <div className="mb-3">
              <label htmlFor="pref-almacen" className="form-label small fw-semibold">
                Almacén predeterminado (<code>sisinv_ultimoalmacen</code>)
              </label>
              <select
                id="pref-almacen"
                className="form-select form-select-sm"
                value={form.ultimoalmacen}
                disabled={cargando || guardando}
                onChange={(e) => setForm({ ...form, ultimoalmacen: e.target.value })}
              >
                <option value="">Todos los almacenes</option>
                {almacenes.map((a) => (
                  <option key={a.idalmacen} value={String(a.idalmacen)}>
                    {a.nombre}
                  </option>
                ))}
              </select>
            </div>

            <div className="mb-3">
              <div className="form-check">
                <input
                  id="pref-compacto"
                  type="checkbox"
                  className="form-check-input"
                  checked={form.compacto === 1}
                  disabled={cargando || guardando}
                  onChange={(e) => setForm({ ...form, compacto: e.target.checked ? 1 : 0 })}
                />
                <label htmlFor="pref-compacto" className="form-check-label small">
                  Modo compacto en listados (<code>sisinv_compacto</code>)
                </label>
              </div>
            </div>

            <div className="d-flex flex-wrap gap-2 pt-2 border-top">
              <button
                type="submit"
                className="btn btn-primary btn-sm"
                disabled={cargando || guardando}
              >
                <i className="bi bi-cookie me-1" />
                {guardando ? 'Guardando...' : 'Guardar cookies'}
              </button>
              <button
                type="button"
                className="btn btn-outline-danger btn-sm"
                disabled={cargando || guardando}
                onClick={restablecerPreferencias}
              >
                <i className="bi bi-trash me-1" />
                Eliminar cookies
              </button>
            </div>
          </form>
        </div>

        <div className="col-lg-7">
          <div className="sisinv-card p-3 h-100">
            <h2 className="h6 fw-bold mb-2">Inspector de cookies HTTP activas</h2>
            <p className="text-muted small mb-3">
              Estado sincronizado entre <code>$_COOKIE</code> en PHP y <code>document.cookie</code> en el navegador.
            </p>

            <div className="table-responsive mb-3">
              <table className="table table-sm table-bordered align-middle mb-0 small">
                <thead className="table-light">
                  <tr>
                    <th>Cookie</th>
                    <th>Valor</th>
                    <th>Estado</th>
                    <th>Parámetros</th>
                  </tr>
                </thead>
                <tbody>
                  {cookiesInfo.map((c) => (
                    <tr key={c.nombre}>
                      <td>
                        <code>{c.nombre}</code>
                        <div className="text-muted" style={{ fontSize: '0.75rem' }}>
                          {c.proposito}
                        </div>
                      </td>
                      <td className="fw-semibold">{c.valor}</td>
                      <td>
                        {c.activa ? (
                          <span className="badge text-bg-success">Persistida</span>
                        ) : (
                          <span className="badge text-bg-secondary">Por defecto</span>
                        )}
                      </td>
                      <td className="text-muted">{c.expiracion}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="bg-light border rounded p-2 small">
              <div className="fw-semibold mb-1">Lectura directa de <code>document.cookie</code>:</div>
              <code className="text-break">{cookieNavegador}</code>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}