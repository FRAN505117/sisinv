import { useEffect, useState } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router-dom';
import { api } from '../api';
import { useAuth } from '../auth';

function leerCookieNavegador(nombre) {
  const coincidencia = document.cookie
    .split('; ')
    .find((fila) => fila.startsWith(`${nombre}=`));
  return coincidencia ? decodeURIComponent(coincidencia.split('=')[1]) : '';
}

export default function Login({ modoInicial = 'login' }) {
  const { usuario, cargando, iniciarSesion } = useAuth();
  const navegar = useNavigate();
  const [searchParams] = useSearchParams();

  const [vista, setVista] = useState(modoInicial);
  const [credencial, setCredencial] = useState('');
  const [contrasena, setContrasena] = useState('');
  const [recordar, setRecordar] = useState(false);

  const [correoRecuperar, setCorreoRecuperar] = useState('');
  const [nuevaClave, setNuevaClave] = useState('');
  const [confirmarClave, setConfirmarClave] = useState('');

  const [enviando, setEnviando] = useState(false);
  const [error, setError] = useState('');
  const [aviso, setAviso] = useState('');

  const tokenUrl = searchParams.get('token') || '';

  useEffect(() => {
    setVista(modoInicial);
    setError('');
    setAviso('');
  }, [modoInicial]);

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

  if (usuario && vista !== 'restablecer') {
    return <Navigate to="/" replace />;
  }

  const manejarLogin = async (e) => {
    e.preventDefault();
    setError('');
    setAviso('');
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

  const manejarOlvide = async (e) => {
    e.preventDefault();
    setError('');
    setAviso('');
    setEnviando(true);

    try {
      const res = await api.post('/auth/olvide', { correo: correoRecuperar });
      setAviso(res.mensaje);
    } catch (err) {
      setError(err.message);
    } finally {
      setEnviando(false);
    }
  };

  const manejarRestablecer = async (e) => {
    e.preventDefault();
    setError('');
    setAviso('');

    if (!tokenUrl) {
      setError('Falta el token de recuperación en el enlace.');
      return;
    }

    if (nuevaClave !== confirmarClave) {
      setError('Las contraseñas no coinciden.');
      return;
    }

    setEnviando(true);
    try {
      const res = await api.post('/auth/restablecer', {
        token: tokenUrl,
        contrasena: nuevaClave,
      });
      setAviso(res.mensaje);
      setNuevaClave('');
      setConfirmarClave('');
    } catch (err) {
      setError(err.message);
    } finally {
      setEnviando(false);
    }
  };

  return (
    <div className="d-flex justify-content-center align-items-center min-vh-100 px-3">
      <div className="sisinv-card p-4 w-100" style={{ maxWidth: '410px' }}>
        <div className="mb-3 border-bottom pb-2">
          <h1 className="h4 fw-bold mb-1">SisInv</h1>
          <p className="text-muted small mb-0">
            {vista === 'login' && 'Control de inventario — Abarrotes y Papelería'}
            {vista === 'olvide' && 'Recuperación de contraseña'}
            {vista === 'restablecer' && 'Crear nueva contraseña'}
          </p>
        </div>

        {error && (
          <div className="alert alert-danger py-2 small" role="alert">
            {error}
          </div>
        )}

        {aviso && (
          <div className="alert alert-success py-2 small" role="alert">
            {aviso}
          </div>
        )}

        {vista === 'login' && (
          <form onSubmit={manejarLogin}>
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

            <div className="d-flex justify-content-between align-items-center mb-3">
              <div className="form-check mb-0">
                <input
                  id="campo-recordar"
                  type="checkbox"
                  className="form-check-input"
                  checked={recordar}
                  onChange={(e) => setRecordar(e.target.checked)}
                />
                <label htmlFor="campo-recordar" className="form-check-label small">
                  Recordar usuario
                </label>
              </div>

              <button
                type="button"
                className="btn btn-link btn-sm p-0 text-decoration-none"
                onClick={() => {
                  setVista('olvide');
                  setError('');
                  setAviso('');
                }}
              >
                Olvidé mi contraseña
              </button>
            </div>

            <button type="submit" className="btn btn-primary w-100" disabled={enviando}>
              {enviando ? 'Entrando...' : 'Iniciar sesión'}
            </button>
          </form>
        )}

        {vista === 'olvide' && (
          <form onSubmit={manejarOlvide}>
            <p className="small text-muted">
              Escribe el correo asociado a tu cuenta y te enviaremos un enlace válido por 30 minutos.
            </p>
            <div className="mb-3">
              <label htmlFor="campo-correo-rec" className="form-label small fw-semibold">
                Correo electrónico
              </label>
              <input
                id="campo-correo-rec"
                type="email"
                className="form-control"
                value={correoRecuperar}
                onChange={(e) => setCorreoRecuperar(e.target.value)}
                required
              />
            </div>

            <button type="submit" className="btn btn-primary w-100 mb-2" disabled={enviando}>
              {enviando ? 'Enviando enlace...' : 'Enviar enlace de recuperación'}
            </button>

            <button
              type="button"
              className="btn btn-outline-secondary btn-sm w-100"
              onClick={() => {
                setVista('login');
                setError('');
                setAviso('');
              }}
            >
              Volver al inicio de sesión
            </button>
          </form>
        )}

        {vista === 'restablecer' && (
          <form onSubmit={manejarRestablecer}>
            <div className="mb-3">
              <label htmlFor="campo-nueva-clave" className="form-label small fw-semibold">
                Nueva contraseña (mínimo 8 caracteres, letra y número)
              </label>
              <input
                id="campo-nueva-clave"
                type="password"
                className="form-control"
                value={nuevaClave}
                onChange={(e) => setNuevaClave(e.target.value)}
                required
              />
            </div>

            <div className="mb-3">
              <label htmlFor="campo-conf-clave" className="form-label small fw-semibold">
                Confirmar nueva contraseña
              </label>
              <input
                id="campo-conf-clave"
                type="password"
                className="form-control"
                value={confirmarClave}
                onChange={(e) => setConfirmarClave(e.target.value)}
                required
              />
            </div>

            <button type="submit" className="btn btn-primary w-100 mb-2" disabled={enviando}>
              {enviando ? 'Guardando...' : 'Guardar nueva contraseña'}
            </button>

            <Link
              to="/login"
              className="btn btn-outline-secondary btn-sm w-100"
              onClick={() => setVista('login')}
            >
              Ir a iniciar sesión
            </Link>
          </form>
        )}
      </div>
    </div>
  );
}