import { useId } from 'react';

export default function PortadaAmanecer({ nombreUsuario, rol }) {
  const uid = useId().replace(/:/g, '');

  const idCielo = `${uid}-cielo`;
  const idAstro = `${uid}-astro`;
  const idSuelo = `${uid}-suelo`;
  const idCamino = `${uid}-camino`;
  const idLuzVentana = `${uid}-luz`;
  const idLuzPorton = `${uid}-porton`;
  const idVelo = `${uid}-velo`;
  const idClip = `${uid}-clip`;

  return (
    <section className="sisinv-portada mb-3" aria-label="Bienvenida al panel de inventario">
      <svg
        className="sisinv-portada-svg sisinv-escena-portada"
        viewBox="0 0 1200 320"
        preserveAspectRatio="xMidYMid slice"
        aria-hidden="true"
      >
        <defs>
          <clipPath id={idClip}>
            <rect x="0" y="0" width="1200" height="320" />
          </clipPath>

          <linearGradient id={idCielo} x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stopColor="var(--escena-cielo-arriba)" />
            <stop offset="56%" stopColor="var(--escena-cielo-medio)" />
            <stop offset="100%" stopColor="var(--escena-cielo-horizonte)" />
          </linearGradient>

          <radialGradient id={idAstro} cx="50%" cy="50%" r="50%">
            <stop offset="0%" stopColor="var(--escena-sol-centro)" stopOpacity="0.95" />
            <stop offset="45%" stopColor="var(--escena-sol-halo)" stopOpacity="0.45" />
            <stop offset="100%" stopColor="var(--escena-sol-halo)" stopOpacity="0" />
          </radialGradient>

          <linearGradient id={idSuelo} x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stopColor="var(--escena-suelo-1)" />
            <stop offset="100%" stopColor="var(--escena-suelo-2)" />
          </linearGradient>

          <linearGradient id={idCamino} x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stopColor="var(--escena-camino-1)" />
            <stop offset="100%" stopColor="var(--escena-camino-2)" />
          </linearGradient>

          <radialGradient id={idLuzVentana} cx="50%" cy="50%" r="50%">
            <stop offset="0%" stopColor="var(--escena-ventana)" stopOpacity="var(--escena-halo-luz)" />
            <stop offset="100%" stopColor="var(--escena-ventana)" stopOpacity="0" />
          </radialGradient>

          <linearGradient id={idLuzPorton} x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stopColor="var(--escena-ventana)" stopOpacity="0.92" />
            <stop offset="100%" stopColor="var(--escena-caja-clara)" stopOpacity="0.78" />
          </linearGradient>

          <linearGradient id={idVelo} x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stopColor="var(--escena-velo)" stopOpacity="0.92" />
            <stop offset="42%" stopColor="var(--escena-velo)" stopOpacity="0.72" />
            <stop offset="68%" stopColor="var(--escena-velo)" stopOpacity="0.12" />
            <stop offset="100%" stopColor="var(--escena-velo)" stopOpacity="0" />
          </linearGradient>
        </defs>

        <g clipPath={`url(#${idClip})`}>
          {/* Cielo */}
          <rect x="0" y="0" width="1200" height="320" fill={`url(#${idCielo})`} />

          {/* Estrellas discretas (solo modo noche) */}
          <g style={{ opacity: 'var(--escena-noche-opacidad)' }} fill="#efe8dd">
            <circle cx="540" cy="44" r="1.4" opacity="0.75" />
            <circle cx="615" cy="72" r="1.1" opacity="0.55" />
            <circle cx="688" cy="34" r="1.6" opacity="0.85" />
            <circle cx="775" cy="54" r="1.2" opacity="0.6" />
            <circle cx="842" cy="28" r="1.5" opacity="0.8" />
            <circle cx="918" cy="66" r="1.1" opacity="0.5" />
            <circle cx="984" cy="38" r="1.7" opacity="0.85" />
            <circle cx="1055" cy="74" r="1.2" opacity="0.6" />
            <circle cx="1128" cy="46" r="1.5" opacity="0.75" />
            <circle cx="1164" cy="92" r="1.1" opacity="0.45" />
          </g>

          {/* Sol de amanecer (solo modo día) */}
          <g style={{ opacity: 'var(--escena-dia-opacidad)' }}>
            <circle cx="730" cy="176" r="138" fill={`url(#${idAstro})`} />
            <circle cx="730" cy="176" r="42" fill="var(--escena-sol-centro)" opacity="0.92" />
            <path
              d="M520 94 Q610 82 695 94 Q640 100 520 94 Z"
              fill="#fffdf9"
              opacity="0.38"
            />
            <path
              d="M845 70 Q945 58 1035 72 Q960 80 845 70 Z"
              fill="#fffdf9"
              opacity="0.32"
            />
          </g>

          {/* Luna creciente discreta (solo modo noche) */}
          <g style={{ opacity: 'var(--escena-noche-opacidad)' }}>
            <circle cx="725" cy="78" r="54" fill={`url(#${idAstro})`} />
            <path
              d="M726 54 A24 24 0 1 0 748 90 A19 19 0 1 1 726 54 Z"
              fill="#efe8dd"
              opacity="0.92"
            />
          </g>

          {/* Cordillera Plano 1 (más lejano) */}
          <path
            className="sisinv-capa-1"
            d="M0 198 L110 156 L245 182 L390 132 L530 168 L675 118 L815 160 L965 114 L1105 154 L1200 130 L1200 265 L0 265 Z"
            fill="var(--escena-mtn-1)"
          />

          {/* Cordillera Plano 2 */}
          <path
            className="sisinv-capa-2"
            d="M0 218 L95 186 L230 204 L355 162 L495 196 L620 152 L760 188 L905 148 L1045 184 L1200 156 L1200 275 L0 275 Z"
            fill="var(--escena-mtn-2)"
          />

          {/* Cordillera Plano 3 */}
          <path
            className="sisinv-capa-3"
            d="M0 236 L140 205 L285 224 L430 184 L575 218 L715 188 L855 212 L995 178 L1125 204 L1200 190 L1200 285 L0 285 Z"
            fill="var(--escena-mtn-3)"
          />

          {/* Cordillera Plano 4 (lomerío cercano) */}
          <path
            className="sisinv-capa-3"
            d="M0 250 Q160 226 320 246 T640 242 T960 238 L1200 224 L1200 290 L0 290 Z"
            fill="var(--escena-mtn-4)"
          />

          {/* Terreno en primer plano */}
          <path
            d="M0 248 Q380 236 740 244 L1200 238 L1200 320 L0 320 Z"
            fill={`url(#${idSuelo})`}
          />

          {/* Camino que conduce hacia el almacén */}
          <path
            d="M175 320 C395 292, 575 268, 825 248 L885 248 C685 274, 540 296, 395 320 Z"
            fill={`url(#${idCamino})`}
          />
          <path
            d="M278 320 C465 294, 620 270, 852 248"
            stroke="var(--escena-muro)"
            strokeWidth="1.5"
            strokeDasharray="8 10"
            opacity="0.35"
            fill="none"
          />

          {/* Halo ambiental de las ventanas sobre el patio */}
          <ellipse cx="835" cy="248" rx="95" ry="26" fill={`url(#${idLuzVentana})`} />
          <ellipse cx="955" cy="252" rx="115" ry="28" fill={`url(#${idLuzVentana})`} />

          {/* Almacén en primer plano (punto focal) */}
          <g className="sisinv-capa-4">
            {/* Sombra base del edificio */}
            <rect x="748" y="246" width="332" height="8" rx="4" fill="#15131c" opacity="0.16" />

            {/* Ala izquierda (mostrador / recepción) */}
            <rect x="752" y="166" width="114" height="84" rx="2" fill="var(--escena-muro-sombra)" />
            <polygon
              points="744,168 809,138 872,168"
              fill="var(--escena-techo-borde)"
            />
            {/* Marquesina del mostrador */}
            <polygon
              points="746,192 868,192 862,201 740,201"
              fill="var(--escena-techo)"
            />

            {/* Ventanas ámbar encendidas en el mostrador */}
            <rect x="766" y="207" width="36" height="28" rx="2" fill="var(--escena-ventana)" />
            <rect x="769" y="210" width="13" height="22" fill="var(--escena-ventana-brillo)" opacity="0.65" />
            <rect x="814" y="207" width="36" height="28" rx="2" fill="var(--escena-ventana)" />
            <rect x="817" y="210" width="13" height="22" fill="var(--escena-ventana-brillo)" opacity="0.65" />

            {/* Nave principal del almacén */}
            <rect x="866" y="132" width="208" height="118" rx="2" fill="var(--escena-muro)" />
            {/* Techo a dos aguas / frontón */}
            <polygon
              points="856,134 970,92 1084,134"
              fill="var(--escena-techo)"
            />
            <polygon
              points="856,134 970,92 970,101 866,139"
              fill="var(--escena-techo-borde)"
            />
            {/* Lintel y franja arquitectónica */}
            <rect x="866" y="134" width="208" height="6" fill="var(--escena-techo-borde)" opacity="0.45" />

            {/* Ventanas altas tipo claraboya encendidas en ámbar */}
            <rect x="890" y="148" width="44" height="16" rx="2" fill="var(--escena-ventana)" />
            <rect x="948" y="148" width="44" height="16" rx="2" fill="var(--escena-ventana)" />
            <rect x="1006" y="148" width="44" height="16" rx="2" fill="var(--escena-ventana)" />
            <rect x="893" y="150" width="38" height="5" fill="var(--escena-ventana-brillo)" opacity="0.7" />
            <rect x="951" y="150" width="38" height="5" fill="var(--escena-ventana-brillo)" opacity="0.7" />
            <rect x="1009" y="150" width="38" height="5" fill="var(--escena-ventana-brillo)" opacity="0.7" />

            {/* Portón de carga abierto con interior iluminado */}
            <rect x="904" y="182" width="112" height="68" rx="2" fill="var(--escena-techo-borde)" />
            <rect x="910" y="188" width="100" height="62" fill={`url(#${idLuzPorton})`} />
            {/* Cortina enrollada arriba del portón */}
            <rect x="910" y="188" width="100" height="13" fill="var(--escena-muro-sombra)" opacity="0.88" />
            <line x1="910" y1="194" x2="1010" y2="194" stroke="var(--escena-techo-borde)" strokeWidth="1.2" opacity="0.5" />
            {/* Siluetas de estantería interior */}
            <rect x="922" y="212" width="24" height="38" fill="var(--escena-caja-oscura)" opacity="0.35" />
            <rect x="954" y="220" width="22" height="30" fill="var(--escena-caja-oscura)" opacity="0.3" />

            {/* Puerta lateral y luminaria */}
            <rect x="1032" y="196" width="24" height="54" rx="2" fill="var(--escena-techo-borde)" />
            <rect x="1036" y="202" width="16" height="18" rx="1" fill="var(--escena-ventana)" />
            <circle cx="1044" cy="186" r="4" fill="var(--escena-ventana-brillo)" />
            <circle cx="1044" cy="186" r="14" fill={`url(#${idLuzVentana})`} />

            {/* Plataforma de carga */}
            <rect x="894" y="248" width="132" height="6" rx="1" fill="var(--escena-muro-sombra)" />
          </g>

          {/* Cajas apiladas junto al andén */}
          <g className="sisinv-capa-4">
            {/* Tarima izquierda */}
            <rect x="692" y="250" width="58" height="5" fill="var(--escena-caja-oscura)" />
            {/* Caja inferior izquierda */}
            <rect x="696" y="226" width="28" height="24" rx="1.5" fill="var(--escena-caja-media)" />
            <polygon points="696,226 704,220 732,220 724,226" fill="var(--escena-caja-clara)" />
            <polygon points="724,226 732,220 732,244 724,250" fill="var(--escena-caja-oscura)" />
            {/* Caja inferior derecha */}
            <rect x="726" y="232" width="22" height="18" rx="1.5" fill="var(--escena-caja-clara)" />
            <polygon points="726,232 732,227 754,227 748,232" fill="var(--escena-ventana-brillo)" opacity="0.65" />
            {/* Caja superior apilada */}
            <rect x="703" y="204" width="22" height="20" rx="1.5" fill="var(--escena-caja-clara)" />
            <polygon points="703,204 710,199 732,199 725,204" fill="var(--escena-ventana-brillo)" opacity="0.7" />
            <polygon points="725,204 732,199 732,219 725,224" fill="var(--escena-caja-media)" />
            <rect x="711" y="204" width="5" height="9" fill="var(--escena-muro)" opacity="0.55" />

            {/* Pila derecha junto a la puerta */}
            <rect x="1068" y="230" width="28" height="22" rx="1.5" fill="var(--escena-caja-media)" />
            <polygon points="1068,230 1074,225 1102,225 1096,230" fill="var(--escena-caja-clara)" />
            <rect x="1073" y="210" width="20" height="18" rx="1.5" fill="var(--escena-caja-clara)" />
            <polygon points="1073,210 1078,206 1098,206 1093,210" fill="var(--escena-ventana-brillo)" opacity="0.7" />
          </g>

          {/* Velo calmado a la izquierda para garantizar contraste del titular */}
          <rect x="0" y="0" width="760" height="320" fill={`url(#${idVelo})`} />
        </g>
      </svg>

      <div className="sisinv-portada-contenido">
        <div className="sisinv-portada-epigrafe">Mostrador de inventario</div>
        <h1 className="sisinv-portada-titulo">Panel general de inventario</h1>
        <p className="sisinv-portada-saludo">
          <span>
            Bienvenido, <strong>{nombreUsuario || 'Usuario'}</strong>
          </span>
          {rol && (
            <span className="sisinv-badge sisinv-badge-neutro">
              Rol: {rol}
            </span>
          )}
        </p>
      </div>
    </section>
  );
}
