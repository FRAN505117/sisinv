import { HashRouter, NavLink, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider, useAuth } from './auth';
import Login from './paginas/Login';
import Inicio from './paginas/Inicio';

const MENU = [
  { ruta: '/', etiqueta: 'Inicio', icono: 'bi-house', permiso: null },
  { ruta: '/productos', etiqueta: 'Productos', icono: 'bi-box-seam', permiso: 'productos.ver' },
  { ruta: '/catalogos', etiqueta: 'Catálogos', icono: 'bi-tags', permiso: 'catalogos.ver' },
  { ruta: '/movimientos', etiqueta: 'Movimientos', icono: 'bi-arrow-left-right', permiso: 'movimientos.ver' },
  { ruta: '/usuarios', etiqueta: 'Usuarios y roles', icono: 'bi-people', permiso: 'usuarios.admin' },
  { ruta: '/archivos', etiqueta: 'Archivos FTP', icono: 'bi-folder2-open', permiso: 'archivos.gestionar' },
  { ruta: '/reportes', etiqueta: 'Reportes', icono: 'bi-file-earmark-bar-graph', permiso: 'reportes.ver' },
  { ruta: '/preferencias', etiqueta: 'Preferencias', icono: 'bi-sliders', permiso: null },
];

function ModuloPendiente({ titulo, fase }) {
  return (
    <div className="sisinv-card p-4">
      <h1 className="h5 fw-bold mb-1">{titulo}</h1>
      <p className="text-muted small mb-0">
        Pantalla reservada para la {fase}. La protección de ruta y permisos ya está activa.
      </p>
    </div>
  );
}

function RutaProtegida({ permiso, children }) {
  const { usuario, cargando, puede } = useAuth();

  if (cargando) {
    return (
      <div className="d-flex justify-content-center align-items-center min-vh-100">
        <span className="text-muted">Cargando sistema...</span>
      </div>
    );
  }

  if (!usuario) {
    return <Navigate to="/login" replace />;
  }

  if (permiso && !puede(permiso)) {
    return (
      <div className="sisinv-card p-4">
        <h2 className="h5 fw-bold text-danger mb-1">Acceso denegado</h2>
        <p className="small text-muted mb-0">
          Tu rol ({usuario.rol}) no cuenta con el permiso <code>{permiso}</code>.
        </p>
      </div>
    );
  }

  return children;
}

function ContenidoMenu({ onNavegar }) {
  const { puede } = useAuth();
  const enlacesVisibles = MENU.filter((item) => !item.permiso || puede(item.permiso));

  return (
    <div className="d-flex flex-column h-100 p-3">
      <div className="pb-3 mb-3 border-bottom border-secondary">
        <div className="fw-bold fs-5">SisInv</div>
        <div className="small text-secondary">Abarrotes y Papelería</div>
      </div>

      <nav className="d-flex flex-column gap-1 flex-grow-1">
        {enlacesVisibles.map((item) => (
          <NavLink
            key={item.ruta}
            to={item.ruta}
            end={item.ruta === '/'}
            onClick={onNavegar}
            className={({ isActive }) => `sisinv-nav-link ${isActive ? 'active' : ''}`}
          >
            <i className={`bi ${item.icono}`} aria-hidden="true" />
            <span>{item.etiqueta}</span>
          </NavLink>
        ))}
      </nav>
    </div>
  );
}

function LayoutPrincipal({ children }) {
  const { usuario, preferencias, cerrarSesion } = useAuth();

  return (
    <div>
      {/* Sidebar escritorio */}
      <aside className="sisinv-sidebar sisinv-sidebar-fija d-none d-lg-block">
        <ContenidoMenu />
      </aside>

      {/* Offcanvas móvil */}
      <div
        className="offcanvas offcanvas-start sisinv-sidebar"
        tabIndex="-1"
        id="menuMovil"
        aria-labelledby="menuMovilLabel"
      >
        <div className="offcanvas-header border-bottom border-secondary">
          <span className="offcanvas-title fw-bold" id="menuMovilLabel">
            SisInv
          </span>
          <button
            type="button"
            className="btn-close btn-close-white"
            data-bs-dismiss="offcanvas"
            aria-label="Cerrar menú"
          />
        </div>
        <div className="offcanvas-body p-0">
          <ContenidoMenu />
        </div>
      </div>

      <div className="sisinv-contenido min-vh-100 d-flex flex-column">
        <header className="sisinv-topbar px-3 py-2 d-flex align-items-center justify-content-between gap-2">
          <div className="d-flex align-items-center gap-2">
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm d-lg-none"
              data-bs-toggle="offcanvas"
              data-bs-target="#menuMovil"
              aria-label="Abrir menú"
            >
              <i className="bi bi-list" />
            </button>
            <span className="small text-muted">
              Almacén activo: <strong>{preferencias?.ultimoalmacen || 'Todos'}</strong>
            </span>
          </div>

          <div className="d-flex align-items-center gap-3">
            <span className="small">
              <strong>{usuario?.usuario}</strong>{' '}
              <span className="text-muted">({usuario?.rol})</span>
            </span>
            <button type="button" className="btn btn-outline-danger btn-sm" onClick={cerrarSesion}>
              <i className="bi bi-box-arrow-right me-1" />
              Salir
            </button>
          </div>
        </header>

        <main className="p-3 p-md-4 flex-grow-1">{children}</main>
      </div>
    </div>
  );
}

function Envuelto({ permiso, children }) {
  return (
    <RutaProtegida permiso={permiso}>
      <LayoutPrincipal>{children}</LayoutPrincipal>
    </RutaProtegida>
  );
}

export default function App() {
  return (
    <AuthProvider>
      <HashRouter>
        <Routes>
          <Route path="/login" element={<Login />} />
          <Route
            path="/"
            element={
              <Envuelto permiso={null}>
                <Inicio />
              </Envuelto>
            }
          />
          <Route
            path="/productos"
            element={
              <Envuelto permiso="productos.ver">
                <ModuloPendiente titulo="Productos" fase="Fase 3" />
              </Envuelto>
            }
          />
          <Route
            path="/catalogos"
            element={
              <Envuelto permiso="catalogos.ver">
                <ModuloPendiente titulo="Catálogos" fase="Fase 3" />
              </Envuelto>
            }
          />
          <Route
            path="/movimientos"
            element={
              <Envuelto permiso="movimientos.ver">
                <ModuloPendiente titulo="Movimientos" fase="Fase 4" />
              </Envuelto>
            }
          />
          <Route
            path="/usuarios"
            element={
              <Envuelto permiso="usuarios.admin">
                <ModuloPendiente titulo="Usuarios y roles" fase="Fase 2" />
              </Envuelto>
            }
          />
          <Route
            path="/archivos"
            element={
              <Envuelto permiso="archivos.gestionar">
                <ModuloPendiente titulo="Archivos FTP" fase="Fase 5" />
              </Envuelto>
            }
          />
          <Route
            path="/reportes"
            element={
              <Envuelto permiso="reportes.ver">
                <ModuloPendiente titulo="Reportes" fase="Fase 6" />
              </Envuelto>
            }
          />
          <Route
            path="/preferencias"
            element={
              <Envuelto permiso={null}>
                <ModuloPendiente titulo="Preferencias y cookies" fase="Fase 5" />
              </Envuelto>
            }
          />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </HashRouter>
    </AuthProvider>
  );
}