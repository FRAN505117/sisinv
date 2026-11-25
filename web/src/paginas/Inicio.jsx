import { Link } from 'react-router-dom';
import { useAuth } from '../auth';

export default function Inicio() {
  const { usuario, puede } = useAuth();

  return (
    <div>
      <div className="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h1 className="h4 fw-bold mb-1">Inicio</h1>
          <p className="text-muted small mb-0">
            Sesión activa como <strong>{usuario?.nombre}</strong> ({usuario?.rol})
          </p>
        </div>
      </div>

      <div className="sisinv-card p-3 mb-3">
        <h2 className="h6 fw-semibold mb-2">Accesos disponibles según tu rol</h2>
        <div className="d-flex flex-wrap gap-2">
          {puede('productos.ver') && (
            <Link to="/productos" className="btn btn-outline-secondary btn-sm">
              Productos
            </Link>
          )}
          {puede('catalogos.ver') && (
            <Link to="/catalogos" className="btn btn-outline-secondary btn-sm">
              Catálogos
            </Link>
          )}
          {puede('movimientos.ver') && (
            <Link to="/movimientos" className="btn btn-outline-secondary btn-sm">
              Movimientos
            </Link>
          )}
          {puede('usuarios.admin') && (
            <Link to="/usuarios" className="btn btn-outline-secondary btn-sm">
              Usuarios y roles
            </Link>
          )}
          {puede('archivos.gestionar') && (
            <Link to="/archivos" className="btn btn-outline-secondary btn-sm">
              Archivos FTP
            </Link>
          )}
          {puede('reportes.ver') && (
            <Link to="/reportes" className="btn btn-outline-secondary btn-sm">
              Reportes
            </Link>
          )}
        </div>
      </div>

      <div className="sisinv-card p-3">
        <h2 className="h6 fw-semibold mb-2">Permisos activos ({usuario?.permisos?.length || 0})</h2>
        <div className="d-flex flex-wrap gap-1">
          {(usuario?.permisos || []).map((permiso) => (
            <span key={permiso} className="badge text-bg-secondary fw-normal">
              {permiso}
            </span>
          ))}
        </div>
      </div>
    </div>
  );
}