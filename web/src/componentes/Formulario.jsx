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
              <div className="modal-header py-2">
                <h2 className="modal-title h6 fw-bold">{titulo}</h2>
                <button
                  type="button"
                  className="btn-close"
                  aria-label="Cerrar"
                  disabled={enviando}
                  onClick={onCerrar}
                />
              </div>
              <div className="modal-body">
                {error && (
                  <div className="alert alert-danger py-2 small" role="alert">
                    {error}
                  </div>
                )}
                {children}
              </div>
              <div className="modal-footer py-2">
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