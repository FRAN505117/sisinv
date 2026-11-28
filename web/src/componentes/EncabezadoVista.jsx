import { useId } from 'react';

export default function EncabezadoVista({ titulo, descripcion = '', acciones = null }) {
  const uid = useId().replace(/:/g, '');
  const idDegradado = `${uid}-horizonte`;

  return (
    <header className="sisinv-encabezado mb-3">
      <svg
        className="sisinv-encabezado-horizonte sisinv-escena-portada"
        viewBox="0 0 340 44"
        preserveAspectRatio="none"
        aria-hidden="true"
      >
        <defs>
          <linearGradient id={idDegradado} x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stopColor="var(--escena-mtn-1)" stopOpacity="0" />
            <stop offset="45%" stopColor="var(--escena-mtn-2)" stopOpacity="0.35" />
            <stop offset="100%" stopColor="var(--escena-mtn-3)" stopOpacity="0.55" />
          </linearGradient>
        </defs>
        <path
          d="M0 44 L95 30 L165 37 L235 16 L295 27 L340 12 L340 44 Z"
          fill={`url(#${idDegradado})`}
        />
        <path
          d="M90 44 L185 33 L255 38 L315 24 L340 30 L340 44 Z"
          fill="var(--escena-mtn-4)"
          opacity="0.22"
        />
      </svg>

      <div className="sisinv-encabezado-contenido d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h1 className="sisinv-encabezado-titulo">{titulo}</h1>
          {descripcion && <p className="sisinv-encabezado-desc">{descripcion}</p>}
        </div>

        {acciones && <div className="d-flex flex-wrap gap-2">{acciones}</div>}
      </div>
    </header>
  );
}
