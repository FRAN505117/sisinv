import { useEffect, useState } from 'react';
import { Navigate, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth';

function leerCookieNavegador(nombre) {
  const coincidencia = document.cookie
    .split('; ')
    .find((fila) => fila.startsWith(`${nombre}=`));
  return coincidencia ? decodeURIComponent(coincidencia.split('=')[1]) : '';
}

export default function Login() {
  const { usuario, cargando, iniciarSesion } = useAuth();
  const navegar = useNavigate();

  const [credencial, setCredencial] = useState('');
  const [contrasena, setContrasena] = useState('');
  const [recordar, setRecordar] = useState(false);
  const [enviando, setEnviando] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    const guardado = leerCookieNavegador('recordarusuario');
    if (guardado) {
      setCredencial(guardado);
      setRecordar(true);
    }
  }, []);

  if (cargando) {
    return (
      <div className="d-flex justify-content-center align-items-center min-vh-100">
        <span className="text-muted">Verificando sesión...</span>
      </div>
    );
  }

  if (usuario) {
    return <Navigate to="/" replace />;
  }

  const manejarEnvio = async (e) => {
    e.preventDefault();
    setError('');
    setEnviando(true);

    try {
      await iniciarSesion({
        usuario: credencial,
        contrasena,
        recordar,
      });
      navegar('/', { replace: true });
    } catch (err) {
      setError(err.message);
    } finally {
      setEnviando(false);
    }
  };

  return (
    <div className="d-flex justify-content-center align-items-center min-vh-100 px-3">
      <div className="sisinv-card p-4 w-100" style={{ maxWidth: '400px' }}>
        <div className="mb-3 border-bottom pb-2">
          <h1 className="h4 fw-bold mb-1">SisInv</h1>
          <p className="text-muted small mb-0">Control de inventario — Abarrotes y Papelería</p>
        </div>

        {error && (
          <div className="alert alert-danger py-2 small" role="alert">
            {error}
          </div>
        )}

        <form onSubmit={manejarEnvio}>
          <div className="mb-3">
            <label htmlFor="campo-usuario" className="form-label small fw-semibold">
              Usuario o correo
            </label>
            <input
              id="campo-usuario"
              type="text"
              className="form-control"
              value={credencial}
              onChange={(e) => setCredencial(e.target.value)}
              autoComplete="username"
              required
            />
          </div>

          <div className="mb-3">
            <label htmlFor="campo-contrasena" className="form-label small fw-semibold">
              Contraseña
            </label>
            <input
              id="campo-contrasena"
              type="password"
              className="form-control"
              value={contrasena}
              onChange={(e) => setContrasena(e.target.value)}
              autoComplete="current-password"
              required
            />
          </div>

          <div className="form-check mb-3">
            <input
              id="campo-recordar"
              type="checkbox"
              className="form-check-input"
              checked={recordar}
              onChange={(e) => setRecordar(e.target.checked)}
            />
            <label htmlFor="campo-recordar" className="form-check-label small">
              Recordar mi usuario en este equipo
            </label>
          </div>

          <button type="submit" className="btn btn-primary w-100" disabled={enviando}>
            {enviando ? 'Entrando...' : 'Iniciar sesión'}
          </button>
        </form>
      </div>
    </div>
  );
}