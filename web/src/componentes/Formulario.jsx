import { useEffect } from 'react';

export default function Formulario({
  abierto,
  titulo,
  onCerrar,
  onSubmit,
  enviando = false,
  textoGuardar = 'Guardar',
  error = '',
  ancho = '',
  children,
}) {
  useEffect(() => {
    if (!abierto) return;
    const manejarTecla = (e) => {
      if (e.key === 'Escape' && !enviando) {
        onCerrar();
      }
    };
    window.addEventListener('keydown', manejarTecla);
    return () => window.removeEventListener('keydown', manejarTecla);
  }, [abierto, enviando, onCerrar]);

  if (!abierto) {
    return null;
  }

  return (
    <>
      <div className="modal-backdrop fade show" />
      <div
        className="modal fade show d-block"
        tabIndex="-1"
        role="dialog"
        aria-modal="true"
        onClick={(e) => {
          if (e.target === e.currentTarget && !enviando) {
            onCerrar();
          }
        }}
      >
        <div className={`modal-dialog modal-dialog-centered ${ancho}`}>
          <div className="modal-content">
            <form onSubmit={onSubmit}>
              <div className="modal-header py-3 px-3 px-sm-4">
                <h2 className="modal-title h6 fw-bold mb-0">{titulo}</h2>
                <button
                  type="button"
                  className="btn-close"
                  aria-label="Cerrar"
                  disabled={enviando}
                  onClick={onCerrar}
                />
              </div>
              <div className="modal-body p-3 p-sm-4">
                {error && (
                  <div className="alert alert-danger py-2 px-3 small d-flex align-items-center gap-2" role="alert">
                    <i className="bi bi-exclamation-triangle-fill" aria-hidden="true" />
                    <span>{error}</span>
                  </div>
                )}
                {children}
              </div>
              <div className="modal-footer py-2 px-3 px-sm-4">
                <button
                  type="button"
                  className="btn btn-outline-secondary btn-sm"
                  disabled={enviando}
                  onClick={onCerrar}
                >
                  Cancelar
                </button>
                <button type="submit" className="btn btn-primary btn-sm" disabled={enviando}>
                  {enviando ? 'Guardando...' : textoGuardar}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </>
  );
}
