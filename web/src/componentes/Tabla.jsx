export default function Tabla({
  columnas = [],
  filas = [],
  claveFila = 'id',
  cargando = false,
  error = '',
  mensajeVacio = 'No hay registros para mostrar.',
  renderAcciones = null,
}) {
  if (cargando) {
    return (
      <div className="sisinv-card p-4 text-center text-muted small" role="status">
        <span className="spinner-border spinner-border-sm me-2" aria-hidden="true" />
        Cargando datos...
      </div>
    );
  }

  if (error) {
    return (
      <div className="alert alert-danger py-2 px-3 small mb-0 d-flex align-items-center gap-2" role="alert">
        <i className="bi bi-exclamation-circle" aria-hidden="true" />
        <span>{error}</span>
      </div>
    );
  }

  if (!filas || filas.length === 0) {
    return (
      <div className="sisinv-card p-4 text-center text-muted small">
        {mensajeVacio}
      </div>
    );
  }

  return (
    <div className="sisinv-card table-responsive">
      <table className="table table-sm table-hover align-middle mb-0">
        <thead>
          <tr>
            {columnas.map((col) => (
              <th key={col.campo} className={col.clase || ''}>
                {col.titulo}
              </th>
            ))}
            {renderAcciones && <th className="text-end">Acciones</th>}
          </tr>
        </thead>
        <tbody>
          {filas.map((fila, idx) => (
            <tr key={fila[claveFila] ?? idx}>
              {columnas.map((col) => (
                <td key={col.campo} className={col.clase || ''}>
                  {col.render ? col.render(fila) : fila[col.campo]}
                </td>
              ))}
              {renderAcciones && (
                <td className="text-end text-nowrap">{renderAcciones(fila)}</td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
