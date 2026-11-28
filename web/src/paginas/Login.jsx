import { useEffect, useId, useState } from 'react';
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
  const uid = useId().replace(/:/g, '');
  const idCielo = `${uid}-cielo`;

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
      <div className="sisinv-login-fondo d-flex justify-content-center align-items-center min-vh-100">
        <span className="text-muted small">Verificando sesión...</span>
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
    if (!/^[a-fA-F0-9]{64}$/.test(tokenUrl)) {
      setError('El enlace contiene un token de recuperación inválido.');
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
    <div className="sisinv-login-fondo d-flex justify-content-center align-items-center min-vh-100 px-3 py-4">
      <div className="sisinv-card sisinv-login-card w-100">
        <svg
          className="sisinv-login-franja sisinv-escena-portada"
          viewBox="0 0 420 76"
          preserveAspectRatio="xMidYMid slice"
          aria-hidden="true"
        >
          <defs>
            <linearGradient id={idCielo} x1="0%" y1="0%" x2="0%" y2="100%">
              <stop offset="0%" stopColor="var(--escena-cielo-arriba)" />
              <stop offset="100%" stopColor="var(--escena-cielo-horizonte)" />
            </linearGradient>
          </defs>
          <rect x="0" y="0" width="420" height="76" fill={`url(#${idCielo})`} />
          <circle cx="316" cy="44" r="14" fill="var(--escena-sol-centro)" opacity="0.85" />
          <path
            d="M0 54 L65 36 L140 48 L225 28 L305 44 L375 30 L420 40 L420 76 L0 76 Z"
            fill="var(--escena-mtn-2)"
          />
          <path
            d="M0 64 L90 48 L180 58 L275 42 L355 54 L420 46 L420 76 L0 76 Z"
            fill="var(--escena-mtn-4)"
          />
          <rect x="304" y="44" width="48" height="26" fill="var(--escena-muro)" />
          <polygon points="300,45 328,32 356,45" fill="var(--escena-techo)" />
          <rect x="316" y="53" width="10" height="9" fill="var(--escena-ventana)" />
          <rect x="332" y="53" width="10" height="9" fill="var(--escena-ventana)" />
        </svg>

        <div className="p-4">
          <div className="mb-3 border-bottom pb-3">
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
                  maxLength={150}
                  title="El usuario o correo no debe exceder 150 caracteres."
                  autoComplete="username"
                  required
                />
                <div className="form-text small">Máximo 150 caracteres.</div>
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
                  maxLength={128}
                  title="La contraseña no debe exceder 128 caracteres."
                  autoComplete="current-password"
                  required
                />
                <div className="form-text small">Máximo 128 caracteres.</div>
              </div>

              <div className="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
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
                  maxLength={150}
                  title="El correo no debe exceder 150 caracteres."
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
                  minLength={8}
                  maxLength={128}
                  pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,128}"
                  title="Debe tener al menos 8 caracteres, una mayúscula, una minúscula y un dígito."
                  required
                />
                <div className="form-text small">Al menos 8 caracteres, una mayúscula, una minúscula y un dígito; máximo 128 caracteres.</div>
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
                  minLength={8}
                  maxLength={128}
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
    </div>
  );
}
